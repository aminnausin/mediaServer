<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource {
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        $user = $request->user();

        return [
            'id' => $this->id,
            'username' => $this->name,
            'name' => $this->name,
            'display_name' => $this->whenLoaded('profile', fn () => $this->display_name ?? $this->name, $this->name),
            'email' => $this->email,
            'created_at' => $this->created_at,
            'last_active' => $this->last_active,
            'is_admin' => $user?->isAdmin() ? $this->id === $user->id : false,
            'avatar' => $this->whenLoaded('avatar', fn () => $this->avatar ? asset("/storage/{$this->avatar->path}") : null),
        ];
    }
}
