<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import RecentlyWatchedCard from '@/components/cards/data/RecentlyWatchedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaShelf from '@/components/scrollArea/MediaShelf.vue';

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

    <ResourceTab class="gap-3">
        <MediaShelf
            v-if="isLoading || !!data?.recently_listened?.length"
            title="Recently Played Music"
            class="space-y-2"
            content-class="gap-2"
            skeleton-class="w-40 aspect-square"
            direction-button-class="h-6 px-2.5"
            :item-count="data?.recently_listened?.length"
            :is-loading="isLoading"
        >
            <template #title>
                <h3 class="text-sm font-medium">Recently Played Music</h3>
            </template>
            <RecentlyWatchedCard
                v-for="record in data?.recently_listened"
                class="w-40"
                verb="Played"
                :key="record.media.id"
                :media="record.media"
                :watch-date="record.recorded_at"
                :force-audio="true"
            />
        </MediaShelf>

        <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No songs listened to yet.</p>
    </ResourceTab>
</template>
