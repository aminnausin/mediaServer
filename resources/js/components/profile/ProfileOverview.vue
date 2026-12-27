<script setup lang="ts">
import type { ProfileResource } from '@/contracts/users';
import type { ComputedRef } from 'vue';

import { computed, inject } from 'vue';
import { useUserActivity } from '@/service/users/useUsers';
import { toFormattedDate } from '@/service/util';
import { cn } from '@aminnausin/cedar-ui';

import BrowseMediaCard from '@/components/cards/data/explore/BrowseMediaCard.vue';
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

const activityDays = computed(() => data.value?.activity?.days ?? []);

const maxActivity = computed(() => Math.max(1, ...activityDays.value.map((day) => day.count)));

function activityIntensity(count: number) {
    if (!count) return 'bg-surface-3 dark:bg-neutral-800';
    if (count / maxActivity.value <= 0.25) return 'bg-green-900/40 dark:bg-green-900/50';
    if (count / maxActivity.value <= 0.5) return 'bg-green-700/60 dark:bg-green-700/70';
    if (count / maxActivity.value <= 0.75) return 'bg-green-600/80 dark:bg-green-600';
    return 'bg-green-500 dark:bg-green-500';
}
</script>

<template>
    <template v-if="profile">
        <ResourceTab class="gap-2 text-xs">
            <h3 class="flex-1 text-xl">@{{ profile.name }}</h3>
            <div class="flex flex-1 flex-col gap-1">
                <p class="text-foreground-1 text-sm">{{ profile?.bio }}</p>
                <div class="hidden flex-wrap gap-1">
                    <MediaTag class="bg-surface-3! text-foreground-0! py-0.5 text-xs dark:bg-neutral-900!"> 2 followers </MediaTag>
                    <MediaTag class="bg-surface-3! text-foreground-0! py-0.5 text-xs dark:bg-neutral-900!"> 7 following </MediaTag>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <h3 class="text-sm font-medium">Overview</h3>
                <div class="grid grid-cols-1 gap-2 @3xs:grid-cols-2 @sm:grid-cols-4">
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

        <ResourceTab class="gap-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Activity</h3>
                <span class="text-foreground-2 text-xs"> {{ data?.overview?.active_days ?? 0 }} active days </span>
            </div>

            <div v-if="activityDays.length" class="scrollbar-minimal flex flex-col gap-2 overflow-x-auto @max-[852px]:pb-2">
                <div class="flex min-w-max gap-1 @min-[853px]:justify-center">
                    <div class="grid grid-flow-col grid-rows-7 gap-1">
                        <div
                            v-for="day in activityDays"
                            :key="day.date"
                            :title="`${day.count} activit${day.count === 1 ? 'y' : 'ies'} on ${toFormattedDate(day.date + 'T12:00:00', false, { day: '2-digit', month: '2-digit', year: 'numeric' })}`"
                            :class="cn('size-3 rounded-[3px] transition-colors', activityIntensity(day.count))"
                        />
                    </div>
                </div>

                <div class="text-foreground-2 flex items-center justify-between text-xs">
                    <span>{{ data?.activity?.from }}</span>
                    <div class="flex items-center gap-1">
                        <span>Less</span>
                        <span
                            v-for="level in [0, 1, 2, 3, 4]"
                            :key="level"
                            :class="cn('size-3 rounded-[3px]', activityIntensity(level === 0 ? 0 : Math.ceil((maxActivity * level) / 4)))"
                        />
                        <span>More</span>
                    </div>
                    <span>{{ data?.activity?.to }}</span>
                </div>
            </div>

            <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No activity yet.</p>

            <div v-else class="bg-surface-3 h-24 animate-pulse rounded-md" />
        </ResourceTab>

        <ResourceTab class="gap-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Recently Watched</h3>
                <span class="text-foreground-2 text-xs"> {{ data?.overview?.videos_watched ?? 0 }} videos </span>
            </div>

            <div v-if="data?.recently_watched?.length" class="xs:grid-cols-3 grid gap-2">
                <BrowseMediaCard v-for="record in data.recently_watched" :key="record.id" :media="record" class="bg-surface-3/50 flex w-auto min-w-0 flex-col gap-1 rounded-md" />
            </div>

            <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No videos watched yet.</p>
        </ResourceTab>

        <ResourceTab class="gap-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Recently Listened</h3>
                <span class="text-foreground-2 text-xs"> {{ data?.overview?.songs_listened ?? 0 }} songs </span>
            </div>

            <div v-if="data?.recently_listened?.length" class="scrollbar-minimal flex gap-2 overflow-auto pb-4">
                <BrowseMediaCard
                    v-for="record in data.recently_listened"
                    :key="record.id"
                    :media="record"
                    :force-audio="true"
                    class="bg-surface-3/50 flex w-32 flex-col gap-1 rounded-md"
                />
            </div>

            <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No songs listened to yet.</p>
        </ResourceTab>

        <ResourceTab class="flex-1">
            <div class="text-foreground-1 flex flex-1 flex-col gap-1">
                <p class="whitespace-pre">
                    {{
                        `Recently Watched:
[Video]  [Video]  [Video]

Recently Listended:
[Song]  [Song]  [Song]

Favorites:
[Video]  [Folder]  [Song]

Connections:
[Anilist]`
                    }}
                </p>
                <div class="mt-auto space-y-2 text-xs">
                    <p>Stats: 12 items watched | 9 hours total</p>
                    <p>This page is a work in progress if it wasn't obvious</p>
                </div>
            </div>
        </ResourceTab>
    </template>
    <ResourceTab v-else class="flex-1 animate-pulse" />
</template>
