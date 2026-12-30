<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import RecentlyWatchedCard from '@/components/cards/data/RecentlyWatchedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import IconPlay from '@/components/icons/IconPlay.vue';

defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <template v-if="isLoading || !!data?.recently_watched?.length">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-medium">Recently Watched</h3>
            </div>

            <div v-if="isLoading" class="dark:bg-surface-2 h-24 animate-pulse rounded-md bg-neutral-300" />

            <div v-else class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
                <RecentlyWatchedCard
                    v-for="record in data?.recently_watched"
                    class="w-auto min-w-0"
                    verb="Played"
                    :key="record.media.id"
                    :media="record.media"
                    :watch-date="record.recorded_at"
                />
            </div>
        </template>

        <div v-else class="border-foreground-1/20 text-foreground-1 flex flex-col items-center gap-1 p-4">
            <div class="flex w-full items-center justify-center gap-2 text-center tracking-widest text-balance">
                <IconPlay class="hidden size-4 shrink-0 *:stroke-[1.4] sm:block" />
                <p>No watch history</p>
            </div>
        </div>
    </ResourceTab>
</template>
