<script setup lang="ts">
import type { VideoResource } from '@/contracts/media.ts';

import { toFormattedDate, toTimeSpan } from '@/service/util';
import { computed } from 'vue';

import BrowseMediaCard from '@/components/cards/data/explore/BrowseMediaCard.vue';

const props = defineProps<{ media: VideoResource; watchDate?: string; verb?: string }>();
const watchedAt = computed(() => props.watchDate ?? props.media.progress_updated_at);
</script>

<template>
    <BrowseMediaCard :media="media">
        <slot>
            <span
                v-if="watchedAt"
                class="text-foreground-1"
                :title="`Created: ${toFormattedDate(media.progress_created_at)}\nUpdated: ${toFormattedDate(media.progress_updated_at)}`"
            >
                {{ verb ?? 'Watched' }} {{ toTimeSpan(watchedAt, '') }}
            </span>
        </slot>
    </BrowseMediaCard>
</template>
