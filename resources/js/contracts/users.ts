import type { ImageResource } from '@/contracts/media';

export interface UserResource {
    id: number;
    username: string;
    name: string;
    email: string;
    avatar?: string;
    is_admin?: boolean;
    created_at: string;
    last_active: string;
}

export interface ProfileResource extends UserResource {
    display_name?: string;
    bio?: string;
    avatar_image?: ImageResource;
    banner_image?: ImageResource;
    primary_avatar_id?: number;
    primary_banner_id?: number;
    editor_id?: number;
    edited_at?: string;
    images?: ImageResource[];
    created_at: string;
    updated_at: string;
}
