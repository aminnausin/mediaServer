<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileUpdateRequest;
use App\Http\Resources\ProfileResource;
use App\Http\Resources\VideoResource;
use App\Models\User;
use App\Traits\HasMeaningfulChanges;
use App\Traits\HasPeriod;
use App\Traits\HttpResponses;
use App\Traits\LogsModelChanges;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProfileController extends Controller {
    use HasMeaningfulChanges;
    use HasPeriod;
    use HttpResponses;
    use LogsModelChanges;

    public function showByName(?string $username = null) {
        if ($username === 'me') {
            $user = request()->user();
            abort_unless($user, 404);
        } else {
            $user = User::where('name', $username)->firstOrFail();
        }

        $user->load(['profile', 'profile.primaryAvatar', 'profile.primaryBanner', 'profile.images']);

        return new ProfileResource($user);
    }

    /**
     * Display the specified resource.
     * Get user by id
     *
     * @return Response
     */
    public function show(int $id) {
        try {
            return new ProfileResource(User::with('profile')->findOrFail(isset($id) ? $id : Auth::id()));
        } catch (ModelNotFoundException $th) {
            return $this->error(null, 'User not found', 404);
        } catch (\Throwable $th) {
            return $this->error(null, 'Unable to get user. Error: ' . $th->getMessage(), 500);
        }
    }

    public function findUser(Request $request) {
        try {
            return new ProfileResource(User::with(['profile', 'profile.primaryAvatar', 'profile.primaryBanner', 'profile.images'])->where('name', $request->username ?? Auth::user()->name)->firstOrFail());
        } catch (ModelNotFoundException $th) {
            return $this->error(null, 'User not found', 404);
        } catch (\Throwable $th) {
            return $this->error(null, 'Unable to get user. Error: ' . $th->getMessage(), 500);
        }
    }

    public function update(ProfileUpdateRequest $request, ?User $user = null) {
        $authUser = $request->user();
        $user ??= $authUser;

        abort_if($user->isNot($authUser) && Gate::denies('admin'), 403);

        $profile = $user->profile()->firstOrCreate();

        $validated = $request->validated();
        $profile->fill($validated);

        if ($profile->isDirty()) {
            if ($this->hasMeaningfulChanges($profile, [])) {
                $profile->fill(['editor_id' => $user->id, 'edited_at' => now()]);
            }

            $this->logModelChanges($profile, [], $user);
            $profile->timestamps = false;
            $profile->save();
            $profile->timestamps = true;
            $profile->refresh();
        }

        $profile->load('primaryAvatar', 'primaryBanner', 'images.user');

        return response()->json(new ProfileResource($user->setRelation('profile', $profile)));
    }

    public function activity(Request $request, string $username) {
        $user = User::query()->where('name', $username)->firstOrFail();
        $isAdmin = Gate::allows('admin');

        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['24_hours', '7_days', '30_days'])],
        ]);

        $this->period = $validated['period'] ?? null;
        $since = $this->period ? now()->sub($this->periodAsInterval()) : null;

        $scopedHistory = fn () => $user->history()
            ->when(! $isAdmin, fn ($query) => $query->whereHas(
                'metadata.video.folder.category',
                fn ($category) => $category->where('is_private', false),
            ));

        $mediaOfType = fn (MediaType $type) => $scopedHistory()->whereHas('metadata', fn ($query) => $query->where('media_type', $type->value));
        $totalPlays = $user->history()->count();

        $recentlyPlayed = fn (MediaType $type, int $limit) => $mediaOfType($type)
            ->when($since, fn ($query) => $query->where('created_at', '>=', $since))
            ->selectRaw('metadata_id, MAX(created_at) AS created_at')
            ->with('metadata.video.metadata.primaryPoster', 'metadata.video.folder', 'metadata.video.metadata.playbackProgress')
            ->groupBy('metadata_id')
            ->reorder()
            ->orderByRaw('MAX(created_at) DESC')
            ->limit($limit)
            ->get()
            ->filter(fn ($record) => $record->metadata?->video)
            ->map(fn ($record) => [
                'recorded_at' => $record->created_at,
                'media' => new VideoResource($record->metadata->video),
            ])
            ->values();

        $mostPlayed = fn (MediaType $type, int $limit) => $mediaOfType($type)
            ->selectRaw('metadata_id, COUNT(*) AS play_count')
            ->with('metadata.video.metadata.primaryPoster', 'metadata.video.folder', 'metadata.video.metadata.playbackProgress')
            ->groupBy('metadata_id')
            ->reorder()
            ->orderByRaw('COUNT(*) DESC, MAX(created_at) DESC')
            ->limit($limit)
            ->get()
            ->filter(fn ($history) => $history->metadata?->video)
            ->map(fn ($history) => [
                'play_count' => (int) $history->play_count,
                'media' => new VideoResource($history->metadata->video),
            ])
            ->values();

        $videosWatched = $mediaOfType(MediaType::VIDEO)->count('metadata_id');
        $songsListened = $mediaOfType(MediaType::AUDIO)->count('metadata_id');

        // 52 weeks of activity
        $start = now()->startOfWeek()->subWeeks(51);
        $end = $start->copy()->addDays(363);
        $now = now();

        $dailyCounts = $user->history()->whereBetween('created_at', [$start, $now])
            ->selectRaw('DATE(created_at) AS date, COUNT(*) AS count')
            ->groupByRaw('DATE(created_at)')
            ->pluck('count', 'date');

        $activityDays = collect(CarbonPeriod::create($start->toDateString(), $end->toDateString()))->map(fn (CarbonInterface $date) => [
            'date' => $date->toDateString(),
            'count' => (int) $dailyCounts->get($date->toDateString(), 0),
        ]);

        $activeDays = $activityDays->where('count', '>', 0)->count();

        return response()->json([
            'overview' => [
                'videos_watched' => $videosWatched,
                'songs_listened' => $songsListened,
                'total_plays' => $totalPlays,
                'active_days' => $activeDays,
                // add total_watchtime
            ],

            'recently_watched' => $recentlyPlayed(MediaType::VIDEO, 6),
            'recently_listened' => $recentlyPlayed(MediaType::AUDIO, 12),
            'most_played' => $mostPlayed(MediaType::VIDEO, 6),
            'most_listened' => $mostPlayed(MediaType::AUDIO, 12),
            'period' => $this->period,

            'activity' => [
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'days' => $activityDays,
            ],
            'connections' => $user->name === 'aminushki' ? [
                ['id' => 1, 'provider' => 'anilist', 'url' => 'https://anilist.co/user/aminushki/', 'username' => 'aminushki'],
                ['id' => 2, 'provider' => 'github', 'url' => 'https://github.com/aminnausin/', 'username' => 'aminnausin'],
            ] : [],
        ]);
    }
}
