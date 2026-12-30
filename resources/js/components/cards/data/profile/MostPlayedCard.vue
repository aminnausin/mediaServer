<script setup lang="ts">
import type { VideoResource } from '@/contracts/media';

import { toPlural } from '@/service/util';

import BrowseMediaCard from '@/components/cards/data/explore/BrowseMediaCard.vue';

defineProps<{
    record: {
        play_count: number;
        media: VideoResource;
    };
}>();
</script>

<template>
    <BrowseMediaCard :media="record.media">
        <span class="text-foreground-1">
            <slot> Played {{ record.play_count }} time{{ toPlural(record.play_count) }} </slot>
        </span>
    </BrowseMediaCard>
</template>
