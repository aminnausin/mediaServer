<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import { toFormattedDate } from '@/service/util';
import { computed } from 'vue';
import { cn } from '@aminnausin/cedar-ui';

import ResourceTab from '@/components/resources/ResourceTab.vue';

const props = defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();

const activityDays = computed(() => props.data?.activity?.days ?? []);
const totalActivity = computed(() => props.data?.activity?.days?.reduce((total, activity) => (total += activity.count), 0) ?? 0);
const maxActivity = computed(() => Math.max(1, ...activityDays.value.map((day) => day.count)));

const intensityClasses = [
    'bg-surface-3 dark:bg-neutral-800',
    'bg-green-900/40 dark:bg-green-900/50',
    'bg-green-700/60 dark:bg-green-700/70',
    'bg-green-600/80 dark:bg-green-600',
    'bg-green-500 dark:bg-green-500',
];

const activityLevel = (count: number) => Math.ceil((count / maxActivity.value) * 4);

const stats = computed(() => [
    { label: 'Activities', value: totalActivity.value },
    { label: 'Peak', value: maxActivity.value },
]);
</script>

<template>
    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Activity</h3>
            <span class="text-foreground-2 text-xs @min-[900px]:hidden"> {{ totalActivity }} activities </span>
        </div>

        <div v-if="activityDays.length" class="flex gap-2">
            <div class="scrollbar-minimal @container/heatmap min-w-0 flex-1 overflow-x-auto">
                <div class="mx-auto w-fit space-y-1 @max-[527px]/heatmap:pb-2">
                    <div class="grid grid-flow-col grid-rows-7 gap-0.5 @min-[792px]/heatmap:gap-0.75 @min-[950px]/heatmap:gap-1">
                        <div
                            v-for="day in activityDays"
                            :key="day.date"
                            :title="`${day.count} activit${day.count === 1 ? 'y' : 'ies'} on ${toFormattedDate(day.date + 'T12:00:00', false, { day: '2-digit', month: '2-digit', year: 'numeric' })}`"
                            :class="
                                cn(
                                    'size-2 rounded-[3px] @min-[634px]/heatmap:size-2.5 @min-[792px]/heatmap:size-3 @min-[950px]/heatmap:size-3.5 @min-[1260px]/heatmap:size-4',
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

            <div class="3xl:max-w-80 3xl:gap-2 hidden max-w-64 flex-1 grid-cols-1 gap-1 @min-[900px]:grid">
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

        <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No activity yet.</p>

        <div v-else class="bg-surface-3 h-24 animate-pulse rounded-md" />
    </ResourceTab>
</template>
