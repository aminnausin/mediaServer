<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import RecentlyWatchedCard from '@/components/cards/data/RecentlyWatchedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaShelf from '@/components/scrollArea/MediaShelf.vue';
import IconMusic from '@/components/icons/IconMusic.vue';

defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <MediaShelf
            v-if="isLoading || !!data?.recently_listened?.length"
            title="Recently Played Music"
            class="space-y-2"
            content-class="gap-2"
            skeleton-class="w-30 sm:w-40 aspect-square"
            direction-button-class="h-6 px-2.5"
            :item-count="data?.recently_listened?.length"
            :is-loading="isLoading"
        >
            <template #title>
                <h3 class="text-sm font-medium">Recently Played Music</h3>
            </template>
            <RecentlyWatchedCard
                v-for="record in data?.recently_listened"
                class="w-30 sm:w-40"
                verb="Played"
                :key="record.media.id"
                :media="record.media"
                :watch-date="record.recorded_at"
                :force-audio="true"
            />
        </MediaShelf>
        <div v-else class="border-foreground-1/20 text-foreground-1 flex flex-col items-center gap-1 p-4">
            <div class="flex w-full items-center justify-center gap-2 text-center tracking-widest text-balance">
                <IconMusic class="hidden size-4 shrink-0 *:stroke-[1.4] sm:block" />
                <p>No listening history</p>
            </div>
        </div>
    </ResourceTab>
</template>
