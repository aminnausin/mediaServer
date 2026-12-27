<script setup lang="ts">
import type { ProfileResource } from '@/contracts/users';
import type { ComputedRef } from 'vue';

import { computed, inject } from 'vue';
import { useUserActivity } from '@/service/users/useUsers';
import { toPlural } from '@/service/util';

import ActivityHistory from '@/components/profile/activity/ActivityHistory.vue';
import MostPlayedCard from '@/components/cards/data/profile/MostPlayedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaTag from '@/components/labels/MediaTag.vue';

const profile = inject<ComputedRef<ProfileResource>>('data')!;

const { data, isLoading } = useUserActivity(() => profile.value.name);

const stats = computed(() => [
    { label: 'Videos Watched', value: data.value?.overview?.videos_watched },
    { label: 'Songs Listened', value: data.value?.overview?.songs_listened },
    { label: 'Total Plays', value: data.value?.overview?.total_plays },
    { label: 'Days Active', value: data.value?.overview?.active_days },
]);
</script>

<template>
    <template v-if="profile">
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

        <ActivityHistory :is-loading="isLoading" :data="data" />

        <ResourceTab class="gap-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Most Watched Videos</h3>
            </div>

            <div v-if="data?.most_played?.length" class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
                <MostPlayedCard v-for="record in data.most_played" :key="record.media.id" :record="record" class="w-auto min-w-0" />
            </div>

            <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No videos watched yet.</p>
        </ResourceTab>

        <ResourceTab class="gap-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Most Listened Music</h3>
            </div>

            <div v-if="data?.most_listened?.length" class="scrollbar-minimal flex gap-2 overflow-auto pb-2">
                <MostPlayedCard v-for="record in data.most_listened" :key="record.media.id" :record="record" :force-audio="true" class="w-40">
                    <slot> Listened to {{ record.play_count }} time{{ toPlural(record.play_count) }} </slot>
                </MostPlayedCard>
            </div>

            <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No songs listened to yet.</p>
        </ResourceTab>
    </template>
    <ResourceTab v-else class="flex-1 animate-pulse" />
</template>
