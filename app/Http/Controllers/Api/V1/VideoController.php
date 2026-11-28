<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\VideoCollectionRequest;
use App\Http\Resources\Metadata\MediaInfoResource;
use App\Http\Resources\VideoResource;
use App\Models\Record;
use App\Models\Video;
use App\Traits\HttpResponses;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class VideoController extends Controller {
    use HttpResponses;

    /**
     * Display a listing of the resource.
     */
    public function getFrom(VideoCollectionRequest $request) {
        try {
            $result = VideoResource::collection(Video::with([
                'metadata',
                'metadata.fonts',
                'metadata.subtitles',
                'metadata.videoTags',
                'metadata.primaryPoster',
                'metadata.images.user',
            ])->where('folder_id', $request->folder_id)->get());

            return $this->success($result);
        } catch (\Throwable $th) {
            return $this->error(null, 'Unable to get videos. Error: ' . $th->getMessage(), 500);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function getMediaInfo(Request $_, Video $video) {
        try {
            $category = $video->folder->category;
            if (! $category || ($category->is_private && ! Gate::allows('admin'))) {
                abort(404);
            }

            $video->load([
                'metadata.fonts',
                'metadata.subtitles',
                'metadata.images.user',
                'metadata.storyboard',
            ]);

            return response()->json(new MediaInfoResource($video));
        } catch (\Throwable $th) {
            Log::error('Unable to get video. Error: ' . $th->getMessage());
        }
    }

    /**
     * Update view counter
     *
     * @return Response
     */
    public function watch(Request $_, Video $video) {
        $metadata = $video->metadata;

        // Only update view count via metadata if it exists (ie do not reset)
        if (isset($metadata->view_count)) {
            $metadata->update(['view_count' => $metadata->view_count + 1]);
        } else {
            Log::alert('RESETING VIEWS ON METADATA:' . $metadata->id, [$metadata]);
            $metadata->update(['view_count' => ($metadata->id ? Record::where('metadata_id', $metadata->id)->count() : 0) + 1]);
        }

        return response()->noContent();
    }
}
