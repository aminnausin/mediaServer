<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import { toPlural } from '@/service/util';

import MostPlayedCard from '@/components/cards/data/profile/MostPlayedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import MediaShelf from '@/components/scrollArea/MediaShelf.vue';

defineProps<{ mostListened?: UserActivityResource['most_listened']; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3" v-if="isLoading || !!mostListened?.length">
        <MediaShelf
            title="Most Listened Music"
            class="space-y-2"
            content-class="gap-2"
            skeleton-class="w-30 sm:w-40 aspect-square"
            direction-button-class="h-6 px-2.5"
            :item-count="mostListened?.length"
            :is-loading="isLoading"
        >
            <template #title>
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-medium">Most Listened Music</h3>
                </div>
            </template>
            <MostPlayedCard v-for="record in mostListened" :key="record.media.id" :record="record" :force-audio="true" class="w-30 sm:w-40">
                Listened to {{ record.play_count }} time{{ toPlural(record.play_count) }}
            </MostPlayedCard>
        </MediaShelf>
    </ResourceTab>
</template>
