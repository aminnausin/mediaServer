import type { Component } from 'vue';

import IconAniList from '@/components/icons/connections/IconAniList.vue';
import IconGitHub from '@/components/icons/connections/IconGitHub.vue';

export const CONNECTION_PROVIDERS = ['anilist', 'github'] as const;
export type ConnectionProvider = (typeof CONNECTION_PROVIDERS)[number];

export const CONNECTION_META: Record<ConnectionProvider, { label: string; icon: Component; color: string; supportsLogin: boolean }> = {
    anilist: { label: 'AniList', icon: IconAniList, color: '#02a9ff', supportsLogin: false }, // 02A9FF 01A9FD  3db4f2
    github: { label: 'GitHub', icon: IconGitHub, color: '#8B949E', supportsLogin: false },
};

export interface ProfileConnectionResource {
    id: number;
    provider: ConnectionProvider;
    username: string;
    url: string;
    is_verified: boolean;
}

// ? what for
export type ProfileConnectionPayload = Pick<ProfileConnectionResource, 'provider' | 'username'>;
