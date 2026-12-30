<script setup lang="ts">
import type { UserActivityDay, UserActivityResource } from '@/contracts/users';

import { toFormattedDate } from '@/service/util';
import { computed } from 'vue';
import { cn } from '@aminnausin/cedar-ui';

import ResourceTab from '@/components/resources/ResourceTab.vue';

const props = defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();

const activityDays = computed(() => props.data?.activity?.days ?? []);
const totalActivity = computed(() => props.data?.activity?.days?.reduce((total, activity) => (total += activity.count), 0) ?? 0);
const maxActivity = computed<UserActivityDay | null>(() =>
    activityDays.value.reduce<UserActivityDay | null>((max, day) => (day.count > 0 && day.count >= (max?.count ?? 0) ? day : max), null),
);

const intensityClasses = [
    'bg-surface-3 dark:bg-neutral-800',
    'bg-green-900/40 dark:bg-green-900/50',
    'bg-green-700/60 dark:bg-green-700/70',
    'bg-green-600/80 dark:bg-green-600',
    'bg-green-500 dark:bg-green-500',
];

const activityLevel = (count: number) => Math.ceil((count / (maxActivity.value?.count || 1)) * 4);

const stats = computed(() => [
    { label: 'Activities', value: totalActivity.value },
    { label: 'Date Most Active', value: maxActivity.value?.date },
]);
</script>

<template>
    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Activity</h3>
            <span v-if="isLoading" class="h-3 w-10 animate-pulse rounded bg-neutral-300 dark:bg-neutral-700/60"> </span>
            <span v-else class="text-foreground-2 text-xs"> past 52 weeks </span>
        </div>
        <div v-if="isLoading" class="dark:bg-surface-2 h-24 animate-pulse rounded-md bg-neutral-300" />

        <div v-else-if="activityDays.length" class="flex gap-2">
            <div class="scrollbar-minimal @container/heatmap min-w-0 flex-1 overflow-x-auto">
                <div class="mx-auto w-full space-y-1 @max-[527px]/heatmap:pb-2">
                    <div class="grid grid-flow-col grid-rows-7 gap-0.5 @min-[792px]/heatmap:gap-0.75 @min-[950px]/heatmap:gap-1">
                        <div
                            v-for="day in activityDays"
                            :key="day.date"
                            :title="`${day.count} activit${day.count === 1 ? 'y' : 'ies'} on ${toFormattedDate(day.date + 'T12:00:00', false, { day: '2-digit', month: '2-digit', year: 'numeric' })}`"
                            :class="
                                cn(
                                    'aspect-square rounded-[3px]',
                                    'min-w-2 @min-[634px]/heatmap:min-w-2.5 @min-[792px]/heatmap:min-w-3 @min-[950px]/heatmap:min-w-3.5 @min-[1260px]/heatmap:min-w-4',
                                    intensityClasses[activityLevel(day.count)],
                                )
                            "
                        />
                    </div>

                    <div class="text-foreground-2 flex w-full items-center justify-between text-xs">
                        <span>{{ data?.activity?.from }}</span>
                        <div class="flex items-center gap-1">
                            <span>Less</span>
                            <span v-for="(color, level) in intensityClasses" :key="level" :class="cn('size-3 rounded-[3px]', color)" />
                            <span>More</span>
                        </div>
                        <span>{{ data?.activity?.to }}</span>
                    </div>
                </div>
            </div>

            <div class="3xl:gap-2 hidden max-w-64 flex-1 grid-cols-1 gap-1 @min-[900px]:grid">
                <div
                    class="bg-surface-3/50 dark:bg-surface-3 flex flex-col items-center justify-center gap-0.5 rounded-md p-2 text-center shadow-sm dark:shadow-none"
                    v-for="stat in stats"
                    :key="stat.label"
                >
                    <span class="3xl:text-base text-sm font-semibold tabular-nums">{{ stat.value?.toLocaleString() ?? '—' }}</span>
                    <span class="text-foreground-2 3xl:text-sm text-xs">{{ stat.label }}</span>
                </div>
            </div>
        </div>

        <p v-else class="text-foreground-2 text-sm">No activity yet.</p>
    </ResourceTab>
</template>
