<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import RecentlyWatchedCard from '@/components/cards/data/RecentlyWatchedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';

const props = defineProps<{ data?: UserActivityResource; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Recently Watched</h3>
            <span class="text-foreground-2 text-xs"> {{ data?.overview?.videos_watched ?? 0 }} videos </span>
        </div>

        <div v-if="data?.recently_watched?.length" class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
            <RecentlyWatchedCard v-for="record in data.recently_watched" :key="record.id" :media="record" class="w-auto min-w-0" />
        </div>

        <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No videos watched yet.</p>
    </ResourceTab>

    <ResourceTab class="gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Recently Listened</h3>
            <span class="text-foreground-2 text-xs"> {{ data?.overview?.songs_listened ?? 0 }} songs </span>
        </div>

        <div v-if="data?.recently_listened?.length" class="scrollbar-minimal flex gap-2 overflow-auto pb-2">
            <RecentlyWatchedCard v-for="record in data.recently_listened" :key="record.id" :media="record" :force-audio="true" class="w-40" />
        </div>

        <p v-else-if="!isLoading" class="text-foreground-2 text-sm">No songs listened to yet.</p>
    </ResourceTab>
</template>
