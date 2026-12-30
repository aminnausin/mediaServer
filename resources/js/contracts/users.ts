import type { ImageResource, VideoResource } from '@/contracts/media';
import type { ProfileConnectionResource } from '@/contracts/connections';

export interface UserResource {
    id: number;
    username: string;
    name: string;
    email: string;
    avatar?: string;
    display_name?: string;
    is_admin?: boolean;
    created_at: string;
    last_active: string;
}

export interface ProfileResource extends Pick<UserResource, 'id' | 'name' | 'username' | 'created_at' | 'avatar'> {
    last_active: string | null;
    primary_avatar_id?: number;
    primary_banner_id?: number;
    avatar_image: ImageResource | null;
    banner_image: ImageResource | null;
    images: ImageResource[] | null;
    editor_id: number | null;
    edited_at: string | null;
    display_name: string | null;
    bio: string | null;
    profile: null;
}

export interface UserActivityResource {
    overview: UserActivityOverview;
    recently_watched: { recorded_at: string; media: VideoResource }[];
    recently_listened: { recorded_at: string; media: VideoResource }[];
    most_played: { play_count: number; media: VideoResource }[];
    most_listened: { play_count: number; media: VideoResource }[];
    activity: UserActivityCalendar;
    connections: ProfileConnectionResource[];
}

export interface UserActivityOverview {
    videos_watched: number;
    songs_listened: number;
    total_plays: number;
    active_days: number;
}

export interface UserActivityCalendar {
    from: string;
    to: string;
    days: UserActivityDay[];
}

export interface UserActivityDay {
    date: string;
    count: number;
}
