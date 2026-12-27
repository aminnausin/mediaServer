<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileUpdateRequest;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Traits\HasMeaningfulChanges;
use App\Traits\HttpResponses;
use App\Traits\LogsModelChanges;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller {
    use HasMeaningfulChanges;
    use HttpResponses;
    use LogsModelChanges;

    public function showByName(?string $username = null) {
        $user = $username
            ? User::where('name', $username)->firstOrFail()
            : request()->user();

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

    public function update(ProfileUpdateRequest $request) {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate();

        $validated = $request->validated();
        $profile->fill($validated);

        if ($profile->isDirty()) {
            $user = Auth::user();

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

        return response()->json(new ProfileResource(
            $user->setRelation('profile', $profile)
        ));
    }
}
