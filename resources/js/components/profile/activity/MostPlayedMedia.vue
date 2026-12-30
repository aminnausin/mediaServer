<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import { toPlural } from '@/service/util';

import MostPlayedCard from '@/components/cards/data/profile/MostPlayedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaShelf from '@/components/scrollArea/MediaShelf.vue';

const props = defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Most Played Videos</h3>
        </div>

        <div v-if="isLoading" class="dark:bg-surface-2 h-24 animate-pulse rounded-md bg-neutral-300" />

        <div v-else-if="data?.most_played?.length" class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
            <MostPlayedCard v-for="record in data.most_played" :key="record.media.id" :record="record" class="w-auto min-w-0" />
        </div>

        <p v-else class="text-foreground-2 text-sm">No videos played yet.</p>
    </ResourceTab>

    <ResourceTab class="gap-3">
        <MediaShelf
            v-if="isLoading || !!data?.most_listened?.length"
            title="Most Listened Music"
            class="space-y-2"
            content-class="gap-2"
            skeleton-class="w-40 aspect-square"
            direction-button-class="h-6 px-2.5"
            :item-count="data?.most_listened?.length"
            :is-loading="isLoading"
        >
            <template #title>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-medium">Most Listened Music</h3>
                </div>
            </template>
            <MostPlayedCard v-for="record in data?.most_listened" :key="record.media.id" :record="record" :force-audio="true" class="w-40">
                Listened to {{ record.play_count }} time{{ toPlural(record.play_count) }}
            </MostPlayedCard>
        </MediaShelf>

        <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No songs listened to yet.</p>
    </ResourceTab>
</template>
