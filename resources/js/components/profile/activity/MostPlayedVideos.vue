<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import MostPlayedCard from '@/components/cards/data/profile/MostPlayedCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';

defineProps<{ mostPlayed?: UserActivityResource['most_played']; isLoading?: boolean }>();
</script>

<template>
    <ResourceTab class="gap-3" v-if="isLoading || !!mostPlayed?.length">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium">Most Played Videos</h3>
        </div>

        <div v-if="isLoading" class="dark:bg-surface-2 h-24 animate-pulse rounded-md bg-neutral-300" />

        <div v-else class="xs:grid-cols-3 grid gap-2 2xl:grid-cols-6">
            <MostPlayedCard v-for="record in mostPlayed" :key="record.media.id" :record="record" class="w-auto min-w-0" />
        </div>
    </ResourceTab>
</template>
