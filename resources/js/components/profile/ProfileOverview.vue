<script setup lang="ts">
import type { ProfileResource } from '@/contracts/users';
import type { ComputedRef } from 'vue';

import { computed, inject } from 'vue';
import { useUserActivity } from '@/service/users/useUsers';

import RecentlyPlayedVideos from '@/components/profile/activity/RecentlyPlayedVideos.vue';
import RecentlyPlayedMusic from '@/components/profile/activity/RecentlyPlayedMusic.vue';
import ProfileConnections from '@/components/profile/overview/ProfileConnections.vue';
import MostPlayedVideos from '@/components/profile/activity/MostPlayedVideos.vue';
import MostPlayedMusic from '@/components/profile/activity/MostPlayedMusic.vue';
import ActivityHistory from '@/components/profile/activity/ActivityHistory.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaTag from '@/components/labels/MediaTag.vue';

const profile = inject<ComputedRef<ProfileResource>>('data')!;
const isOwnProfile = inject<ComputedRef<boolean>>('isOwnProfile')!;

const { data, isLoading } = useUserActivity(() => profile.value.name);

type Item = { media: { id: number } };

const hideIfSame = <T extends Item>(most: T[] = [], recent: Item[] = []) => {
    const recentIds = new Set(recent.map((item) => item.media.id));
    const isSame = most.length === recent.length && most.every((item) => recentIds.has(item.media.id));

    return isSame ? [] : most;
};

const mostPlayedVideos = computed(() => hideIfSame(data.value?.most_played, data.value?.recently_watched));
const mostListenedMusic = computed(() => hideIfSame(data.value?.most_listened, data.value?.recently_listened));

const stats = computed(() => [
    { label: 'Videos Watched', value: data.value?.overview?.videos_watched },
    { label: 'Songs Listened', value: data.value?.overview?.songs_listened },
    { label: 'Total Plays', value: data.value?.overview?.total_plays },
    { label: 'Days Active', value: data.value?.overview?.active_days },
]);
</script>

<template>
    <template v-if="isLoading">
        <ResourceTab class="gap-1 text-sm">
            <span class="bg-foreground-0/10 h-6 w-32 max-w-full animate-pulse rounded"></span>
        </ResourceTab>

        <ResourceTab class="3xl:text-sm gap-2 text-xs">
            <h3 class="text-sm font-medium">Overview</h3>
            <div class="grid animate-pulse grid-cols-2 gap-2 @lg:grid-cols-4">
                <div class="dark:bg-surface-2 min-h-16 rounded-md bg-neutral-300 p-3 text-center shadow-sm dark:shadow-none" v-for="stat in 4" :key="stat"></div>
            </div>
        </ResourceTab>
    </template>
    <template v-else-if="profile">
        <ResourceTab class="gap-1 text-sm">
            <h3 class="flex-1 text-xl">@{{ profile.name }}</h3>
            <p class="text-foreground-1">{{ profile?.bio }}</p>

            <div class="mt-2 flex flex-wrap gap-1">
                <MediaTag class="bg-surface-3! text-foreground-0! py-0.5 text-xs dark:bg-neutral-900!"> 0 followers </MediaTag>
                <MediaTag class="bg-surface-3! text-foreground-0! py-0.5 text-xs dark:bg-neutral-900!"> 0 following </MediaTag>
            </div>
        </ResourceTab>

        <ResourceTab class="3xl:text-sm gap-2 text-xs">
            <div class="flex flex-col gap-2">
                <h3 class="text-sm font-medium">Overview</h3>
                <div class="grid grid-cols-2 gap-2 @lg:grid-cols-4">
                    <div
                        class="bg-surface-3/50 dark:bg-surface-3 flex flex-col items-center justify-center gap-0.5 rounded-md p-3 text-center shadow-sm dark:shadow-none"
                        v-for="stat in stats"
                        :key="stat.label"
                    >
                        <span class="text-base font-semibold tabular-nums">{{ stat.value?.toLocaleString() ?? '—' }}</span>
                        <span class="text-foreground-2">{{ stat.label }}</span>
                    </div>
                </div>
            </div>
        </ResourceTab>
    </template>

    <ActivityHistory :is-loading="isLoading" :data="data" />
    <MostPlayedVideos :is-loading="isLoading" :most-played="mostPlayedVideos" />
    <RecentlyPlayedVideos :is-loading="isLoading" :data="data" />
    <MostPlayedMusic :is-loading="isLoading" :most-listened="mostListenedMusic" />
    <RecentlyPlayedMusic :is-loading="isLoading" :data="data" />
    <ProfileConnections :is-loading="isLoading" :data="data" :is-own-profile="isOwnProfile" />
</template>
