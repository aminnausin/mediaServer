<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource {
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        $profile = $this->relationLoaded('profile') ? $this->profile : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->name,
            'created_at' => $this->created_at,
            'last_active' => $this->last_active,
            'avatar' => $profile?->relationLoaded('primaryAvatar') && $profile->primaryAvatar ? asset("/storage/{$profile->primaryAvatar->path}") : null,

            'primary_avatar_id' => $profile?->primary_avatar_id,
            'primary_banner_id' => $profile?->primary_banner_id,
            'avatar_image' => $profile?->relationLoaded('primaryAvatar') ? new ImageResource($profile->primaryAvatar) : null,
            'banner_image' => $profile?->relationLoaded('primaryBanner') ? new ImageResource($profile->primaryBanner) : null,
            'images' => $profile?->relationLoaded('images') ? ImageResource::collection($profile->images) : null,

            'editor_id' => $profile?->editor_id,
            'edited_at' => $profile?->edited_at,

            'display_name' => $profile?->display_name,
            'bio' => $profile?->bio,

            'profile' => $profile && false ? [
                'id' => $profile->id,
                'uuid' => $profile->uuid,
            ] : null,
        ];
    }
}
