<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Metadata;
use App\Models\Record;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Traits\HasPeriod;
use App\Traits\HttpResponses;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AnalyticsController extends Controller {
    use HasPeriod;
    use HttpResponses;

    public function index(Request $request) {
        $this->period = $request->query('period', '1_hour');
        $interval = $this->periodAsInterval();
        $startDate = now()->sub($interval);

        $changes = Cache::flexible("stats_$this->period", [60, 90], $this->generateStats($startDate));

        return ['changes' => $changes, 'period' => $this->periodForHumans()];
    }

    public function getDashboardStats(Request $request) {
        // Unimplemented
    }

    private function generateStats(Carbon $startDate) {
        $createdBefore = fn (Builder $q) => $q->where('created_at', '<', $startDate);

        // Old
        $existedBefore = fn (Builder $q, string $column) => $q
            ->whereNotNull($column)
            ->where(
                fn ($q) => $q
                    ->where(
                        fn ($q) => $q
                            ->whereNotNull('created_at')
                            ->where('created_at', '<', $startDate)
                    )
                    ->orWhere(
                        fn ($q) => $q
                            ->whereNull('created_at')
                            ->whereNotNull('updated_at')
                            ->where('updated_at', '<', $startDate)
                    )
            );

        // New
        $beforeStart = fn (Builder $q) => $q->whereRaw('COALESCE(created_at, updated_at) < ?', [$startDate]);
        $existedBefore = fn (Builder $q, string $column) => $beforeStart($q->whereNotNull($column));

        $deletedSince = fn (Builder $q, string $column) => $q->whereNull($column)->where('deleted_at', '>=', $startDate)->where('created_at', '<', $startDate);
        $previousCount = fn (Builder $q, string $column) => $existedBefore(clone $q, $column)->count() + $deletedSince(clone $q, $column)->count();

        // previous = existing + deleted since

        $media = fn (MediaType $type) => Metadata::where('media_type', $type);

        $stats = [
            'libraries' => [Category::query(), $createdBefore(Category::query())->count()],
            'folders' => [Series::whereNotNull('folder_id'), $previousCount(Series::query(), 'folder_id')],
            'videos' => [$media(MediaType::VIDEO)->whereNotNull('video_id'), $previousCount($media(MediaType::VIDEO), 'video_id')],
            'songs' => [$media(MediaType::AUDIO)->whereNotNull('video_id'), $previousCount($media(MediaType::AUDIO), 'video_id')],
            'users' => [User::query(), $createdBefore(User::query())->count()],
            'tags' => [Tag::query(), $createdBefore(Tag::query())->count()],
            'views' => [Record::query(), $createdBefore(Record::query())->count()],
        ];

        return collect($stats)->map(function (array $queries, string $title) {
            [$count, $prev] = [$queries[0]->count(), $queries[1]];

            return [
                'title' => $title,
                'count' => $count,
                'change' => $count - $prev,
                'change_pct' => $prev > 0 ? round((($count - $prev) / $prev) * 100, 2) : 0,
                'prev' => $prev,
            ];
        })->values()->all();
    }
}
