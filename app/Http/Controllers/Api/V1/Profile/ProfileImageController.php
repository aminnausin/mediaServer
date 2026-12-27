<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Data\Images\ImageUpdateData;
use App\Enums\ImageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ProfileImageUpdateRequest;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Services\Images\ImageService;
use App\Traits\HasMeaningfulChanges;
use App\Traits\HasModelHelpers;
use App\Traits\HasTags;
use App\Traits\HttpResponses;
use App\Traits\LogsModelChanges;
use Illuminate\Support\Facades\Gate;

class ProfileImageController extends Controller {
    use HasMeaningfulChanges;
    use HasModelHelpers;
    use HasTags;
    use HttpResponses;
    use LogsModelChanges;

    public function updateImages(ProfileImageUpdateRequest $request, User $user, ImageService $imageService) {
        if ($user?->id && ! Gate::allows('admin')) {
            abort(403);
        }

        $user = $user ?? $request->user();
        $profile = $user->profile()->firstOrCreate();

        $imageUpdateData = ImageUpdateData::fromRequest($request, $user, Gate::allows('admin'));
        $image = $imageService->resolveUpdatedImage($profile, $imageUpdateData);

        if ($imageUpdateData->mode !== 'remove' && ! $image) {
            abort(422, 'Image could not be resolved.');
        }

        match ($imageUpdateData->imageType) {
            ImageType::AVATAR => [$profile->primary_avatar_id = $image?->id, $profile->avatar_updated_at = now()],
            ImageType::BANNER => [$profile->primary_banner_id = $image?->id, $profile->banner_updated_at = now()],
            default => null,
        };

        if ($profile->isDirty()) {
            $profile->fill(['editor_id' => $imageUpdateData->user->id, 'edited_at' => now()]);
            $this->logModelChanges($profile, ['request' => ['type' => 'update images', ...$request->validated()]], $imageUpdateData->user);
            $profile->save();
        }

        $imageService->softDeleteImages($profile, $imageUpdateData);
        $profile->refresh();
        $profile->load('primaryAvatar', 'primaryBanner');

        return response()->json(new ProfileResource(
            $user->setRelation('profile', $profile)
        ));
    }
}
