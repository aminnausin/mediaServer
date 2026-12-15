<script setup lang="ts">
import { computed } from 'vue';

const EDGE_TOLERANCE = 0.5;

const props = defineProps<{
    start: number;
    end?: number;
    duration?: number; // takes priority over end
    currentTime: number;
    timeDuration: number;
}>();

const position = (fraction: number) => `calc(var(--thumb) / 2 + (100cqw - var(--thumb)) * ${fraction})`;

const layout = computed(() => {
    const total = props.timeDuration;
    if (!total) return null;

    const rawEnd = props.duration !== undefined ? props.start + props.duration : (props.end ?? props.start);
    const start = Math.min(Math.max(props.start, 0), total);
    const end = Math.min(Math.max(rawEnd, start), total);
    if (end <= start) return null;

    // segments at either end also cover the thumb padding
    const left = start <= EDGE_TOLERANCE ? '0px' : position(start / total);
    const right = end >= total - EDGE_TOLERANCE ? '100cqw' : position(end / total);

    let fill = `calc(${position(props.currentTime / total)} - ${left})`;
    if (props.currentTime <= start) fill = '0px';
    else if (props.currentTime >= end) fill = '100%';

    return { box: { left, width: `calc(${right} - ${left})` }, fill: { width: fill } };
});
</script>

<template>
    <div v-if="layout" class="segment absolute inset-0">
        <div class="absolute inset-y-0 bg-(--segment-color)/50" :style="layout.box">
            <div class="h-full bg-(--segment-fill)" :style="layout.fill" />
        </div>
    </div>
</template>

<style lang="css" scoped>
.segment {
    container-type: inline-size;
    --thumb: 4px;

    @media (width < 40rem /* 640px sm */) {
        --thumb: 8px;
    }
}

.group:hover .segment,
.group:focus-within .segment {
    --thumb: 8px;
}
</style>

<style lang="css">
:where(.segment) {
    --segment-color: var(--color-yellow-500);
    --segment-fill: var(--segment-color);
}
</style>
