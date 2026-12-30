<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import RecentlyWatchedCard from '@/components/cards/data/RecentlyWatchedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';

defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Recently Watched</h3>
        </div>

        <div v-if="isLoading" class="dark:bg-surface-2 h-24 animate-pulse rounded-md bg-neutral-300" />

        <div v-else-if="data?.recently_watched?.length" class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
            <RecentlyWatchedCard
                v-for="record in data.recently_watched"
                class="w-auto min-w-0"
                verb="Played"
                :key="record.media.id"
                :media="record.media"
                :watch-date="record.recorded_at"
            />
        </div>

        <p v-else class="text-foreground-2 text-sm">No videos watched yet.</p>
    </ResourceTab>
</template>
