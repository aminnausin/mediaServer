<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, useId, useTemplateRef } from 'vue';
import { getClientX, toFormattedDuration } from '@/service/util';
import { useChapters } from '@/components/video/chapters/useChapters';
import { throttle } from 'lodash-es';
import { cn } from '@aminnausin/cedar-ui';

import PlayerTimelineSegment from '@/components/video/timeline/PlayerTimelineSegment.vue';
import PlayerTooltipTimeline from '@/components/video/PlayerTooltipTimeline.vue';

const sliderStep = 0.01;
const thumbWidth = 8;

const emit = defineEmits<{
    seek: [];
    seekPreview: [];
    keyBind: [event: KeyboardEvent, override?: boolean];
}>();

const props = defineProps<{
    bufferPercentage: number;
    timeDuration: number;
    videoButtonOffset: number;
    timeElapsedVerbose: string;
}>();

const { chapters, chapterAt } = useChapters();

const progressTooltip = useTemplateRef('progress-tooltip');
const progressContainer = useTemplateRef('progress-container');
const progressBar = useTemplateRef('progress-bar');

const containerWidth = ref(0);

const timeElapsed = defineModel<number>({ required: true });
const timeSeekingDisplay = ref('');
const timeSeekingSeconds = ref(0);

const thumbX = computed(() => {
    if (!progressContainer.value) return 0;
    const clamped = Math.min(Math.max(timeElapsed.value, 0), 100);

    return (clamped / 100) * (containerWidth.value - thumbWidth);
});

const handleKeydown = (event: KeyboardEvent) => {
    const allowedKeys = new Set(['Tab', 'Shift']);

    if (!allowedKeys.has(event.key)) {
        event.preventDefault();
    }

    emit('keyBind', event, !allowedKeys.has(event.key));
};

function showTooltip(event: MouseEvent | TouchEvent) {
    if (!progressTooltip.value) return;
    progressTooltip.value.show();
    if ('touches' in event) handleProgressTooltip(event);
}

function hideTooltip() {
    if (!progressTooltip.value) return;
    progressTooltip.value.hide();
}

const handleProgressTooltip = throttle((event: MouseEvent | TouchEvent) => {
    getProgressTooltip(getClientX(event));
    requestAnimationFrame(() => {
        if (!progressTooltip.value) return;
        progressTooltip.value.calculateTooltipPosition(event);
    });
}, 7);

const getProgressTooltip = (clientX: number) => {
    if (!props.timeDuration || !progressBar.value) return;

    const rect = progressBar.value.getBoundingClientRect();
    const offsetX = clientX - rect.left;

    const extendedLeft = thumbWidth / 2;
    const extendedRight = rect.width - thumbWidth / 2;

    const clampedX = Math.min(Math.max(offsetX, extendedLeft), extendedRight);

    const percent = (clampedX - extendedLeft) / (extendedRight - extendedLeft);

    const steppedDuration = Math.round((percent * props.timeDuration) / sliderStep) * sliderStep;
    const clampedDuration = Math.min(Math.max(0, steppedDuration), props.timeDuration);

    const chapterName = chapterAt(clampedDuration)?.name;

    timeSeekingSeconds.value = clampedDuration;
    timeSeekingDisplay.value = (toFormattedDuration(clampedDuration, true, 'digital') ?? '00:00') + (chapterName ? ` ${chapterName}` : '');
};

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
    if (!progressContainer.value) return;

    resizeObserver = new ResizeObserver(([entry]) => {
        containerWidth.value = entry.contentRect.width;
    });

    resizeObserver.observe(progressContainer.value);
});

onUnmounted(() => {
    if (!resizeObserver) return;

    if (progressContainer.value) {
        resizeObserver.unobserve(progressContainer.value);
    }

    resizeObserver?.disconnect();
    resizeObserver = null;
});

defineExpose({ progressTooltip });
</script>

<template>
    <!-- Timeline -->
    <section class="relative flex h-8 min-h-8 w-full flex-1 flex-col-reverse rounded-full px-2">
        <PlayerTooltipTimeline
            ref="progress-tooltip"
            :tooltip-text="timeSeekingDisplay"
            :tooltip-time="timeSeekingSeconds"
            :target-element="progressContainer ?? undefined"
            :offset="2"
            :tooltip-delay="0"
            class="bottom-4 capitalize"
        />
        <div class="group peer pointer-events-auto relative flex h-2 min-h-2 items-center select-none" ref="progress-container" role="group" aria-label="Video progress slider">
            <!-- Padding -->
            <div class="absolute -top-4 h-4 w-full" />
            <!-- Timeline -->
            <div
                :class="[
                    'pointer-events-none w-full overflow-clip bg-white/30 transition-[height,border-radius] duration-100 ease-in-out',
                    'rounded-[1px] sm:rounded-full sm:group-focus-within:rounded-[1px] sm:group-hover:rounded-[1px]',
                    'mobile-hover h-2 sm:h-1 sm:group-focus-within:h-2 sm:group-hover:h-2',
                ]"
                style="transform: scaleY(1)"
            >
                <div
                    class="buffer"
                    :style="{
                        '--container-width': containerWidth,
                        '--time-buffer': bufferPercentage,
                        '--thumb-width': thumbWidth,
                        transform: `scaleX(calc(var(--scale-x) / 100))`,
                    }"
                />

                <div
                    class="progress"
                    :style="{
                        '--container-width': containerWidth,
                        '--time-elapsed': timeElapsed,
                        '--thumb-width': thumbWidth,
                        transform: `scaleX(calc(var(--scale-x) / 100))`,
                    }"
                />

                <PlayerTimelineSegment
                    v-for="chapter in chapters"
                    :key="chapter.start"
                    :start="chapter.start"
                    :end="chapter.end"
                    :current-time="(timeElapsed / 100) * timeDuration"
                    :time-duration="timeDuration"
                />
            </div>

            <div
                :class="[
                    'pointer-events-none absolute transition-[top] duration-100 ease-in-out',
                    'mobile-hover top-0 sm:top-0.5 sm:group-focus-within:top-0 sm:group-hover:top-0',
                ]"
                :style="{
                    '--thumb-offset': `${(Math.min(Math.max(timeElapsed, 0), 100) / 100) * (thumbWidth / 2)}px`,
                    transform: `translateX(${thumbX}px)`,
                }"
            >
                <div
                    ref="progress-thumb"
                    :class="[
                        'thumb rounded-full bg-white transition-[width,height,transform] duration-100 ease-in-out',
                        'mobile-hover size-2 sm:size-1 sm:group-focus-within:size-2 sm:group-hover:size-2',
                    ]"
                ></div>
            </div>

            <input
                @mousemove="handleProgressTooltip"
                @touchmove="handleProgressTooltip"
                @input="emit('seekPreview')"
                @change="emit('seek')"
                @mouseenter="showTooltip"
                @mouseleave="hideTooltip"
                @touchstart="showTooltip"
                @touchend="hideTooltip"
                @touchcancel="hideTooltip"
                @keydown="handleKeydown"
                ref="progress-bar"
                placeholder="0"
                v-model.number="timeElapsed"
                type="range"
                min="0"
                max="100"
                value="0"
                :id="useId()"
                :step="sliderStep"
                :aria-valuemin="0"
                :aria-valuemax="timeDuration"
                :aria-valuenow="`${timeElapsed as number}`"
                :aria-valuetext="timeElapsedVerbose"
                :class="cn('slider pointer-events-auto absolute top-0 left-0 h-2! w-full items-center', 'focus:outline-none')"
                :style="{
                    '--thumb-color': 'ffffff00',
                    '--track-color': 'ffffff00',
                    '--progress-color': 'ffffff00',
                }"
            />
        </div>
        <slot> </slot>
    </section>
</template>

<style lang="css" scoped>
.thumb {
    transform: translateX(var(--thumb-offset));
}

.group:hover .thumb,
.group:focus-within .thumb {
    --thumb-offset: 0px;
}

.mobile-hover .thumb {
    @media (width < 40rem /* 640px sm */) {
        --thumb-offset: 0px;
    }
}

.video-timeline {
    width: calc(100% + 8px);
    left: -4px;
}

.progress {
    --thumb-width: 8;
    --thumb-offset: calc(var(--thumb-width) / 2);
    --container-width: 0;
    --time-elapsed: 0;
    --scale-x: calc((var(--thumb-offset) / 2 / var(--container-width)) * 100 + var(--time-elapsed) * (1 - var(--thumb-offset) / var(--container-width)));

    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 100%;
    transform-origin: left center;

    /* red background: #f03; */
    background: #111827;
}

.group:hover .progress {
    --thumb-offset: var(--thumb-width);
}

.mobile-hover .progress {
    @media (width < 40rem /* 640px sm */) {
        --thumb-offset: var(--thumb-width);
    }
}

.buffer {
    --buffer-color: rgba(255, 255, 255, 0.3);

    --thumb-width: 8;
    --thumb-offset: calc(var(--thumb-width) / 2);
    --container-width: 0;
    --time-buffer: 0;
    --scale-x: calc((var(--thumb-offset) / 2 / var(--container-width)) * 100 + var(--time-buffer) * (1 - var(--thumb-offset) / var(--container-width)));

    position: absolute;
    left: 0;
    bottom: 0;
    width: 100%;
    height: 100%;
    transform-origin: left center;

    background: var(--buffer-color);
}
</style>
