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
        $startDate = today()->sub($interval);

        $changes = Cache::flexible("stats_$this->period", [60, 90], $this->generateStats($startDate));

        return ['changes' => $changes, 'period' => $this->periodForHumans()];
    }

    public function getDashboardStats(Request $request) {
        // Unimplemented
    }

    private function generateStats(Carbon $startDate) {
        $createdBefore = fn (Builder $q) => $q->where('created_at', '<', $startDate);
        $existedBefore = fn (Builder $q, string $column) => $createdBefore($q)
            ->where(fn ($q) => $q->whereNotNull($column)->orWhere('updated_at', '>=', $startDate));

        $media = fn (MediaType $type) => Metadata::where('media_type', $type);

        $stats = [
            'libraries' => [Category::query(), $createdBefore(Category::query())],
            'folders' => [Series::whereNotNull('folder_id'), $existedBefore(Series::query(), 'folder_id')],
            'videos' => [$media(MediaType::VIDEO)->whereNotNull('video_id'), $existedBefore($media(MediaType::VIDEO), 'video_id')],
            'songs' => [$media(MediaType::AUDIO)->whereNotNull('video_id'), $existedBefore($media(MediaType::AUDIO), 'video_id')],
            'users' => [User::query(), $createdBefore(User::query())],
            'tags' => [Tag::query(), $createdBefore(Tag::query())],
            'views' => [Record::query(), $createdBefore(Record::query())],
        ];

        return collect($stats)->map(function (array $queries, string $title) {
            [$count, $prev] = [$queries[0]->count(), $queries[1]->count()];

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
