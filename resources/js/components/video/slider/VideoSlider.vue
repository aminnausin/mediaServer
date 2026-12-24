<script setup lang="ts">
import type { Component } from 'vue';

import { computed, useId, useTemplateRef, watch } from 'vue';
import { cn } from '@aminnausin/cedar-ui';

import VideoTooltipBase from '@/components/video/tooltip/VideoTooltipBase.vue';

import ProiconsFullScreenMaximize from '~icons/proicons/full-screen-maximize';

const props = withDefaults(
    defineProps<{
        icon?: Component;
        title?: string;
        text?: string;
        useTooltip?: boolean;
        tooltipArrow?: boolean;
        style?: string;
        offset?: number;
        targetElement?: HTMLElement;
        controls?: boolean;
        forceVisibility?: boolean;
        action?: (...args: any[]) => void;
        wheelAction?: (event: WheelEvent) => void;
    }>(),
    {
        icon: ProiconsFullScreenMaximize,
        tooltipArrow: false,
        useTooltip: true,
        style: '',
        offset: 8,
    },
);

const tooltip = useTemplateRef('tooltip');
const model = defineModel<number>({
    default: 1,
    get: (value) => Number(value),
    set: (value) => Number(value),
});

const volume = computed({
    get: () => Number(model.value) * 100,
    set: (value) => {
        model.value = value / 100;
    },
});

const tooltipToggle = (event: MouseEvent, state: boolean = true) => {
    if (!props.useTooltip || !tooltip.value) return;

    tooltip.value.tooltipToggle(event, state);
};

watch(
    () => props.controls,
    () => {
        if (!props.controls) tooltipToggle(new MouseEvent('mouseleave'), false);
    },
);
</script>
<template>
    <div
        :class="
            cn(
                'relative mx-1 flex h-4 w-20 max-w-10 items-center duration-300 ease-out sm:max-w-12 2xl:max-w-20',
                !forceVisibility && [
                    'sm:group-focus-within:visible sm:group-hover:visible',
                    'sm:group-focus-within:mx-1 sm:group-hover:mx-1',
                    'sm:group-focus-within:w-12 sm:group-hover:w-12',
                    '2xl:group-focus-within:w-20 2xl:group-hover:w-20',
                    'sm:invisible sm:mx-0 sm:w-0',
                    '',
                ],
            )
        "
        @wheel="wheelAction"
    >
        <input
            :id="useId()"
            v-model.number="volume"
            type="range"
            min="0"
            max="100"
            step="1"
            aria-label="Volume"
            :aria-valuetext="`${volume.toFixed(0)}% volume`"
            :class="cn('slider animate volume h-2.5 w-full py-1 [--thumb-size:2.5] sm:h-2 sm:[--thumb-size:2]', 'outline-offset-2 focus-visible:outline-2', style)"
            :title="title"
            @input="action"
            @mouseenter="tooltipToggle"
            @mouseleave="(e) => tooltipToggle(e, false)"
        />
        <VideoTooltipBase v-if="useTooltip" v-cloak :tooltip-text="text" :tooltip-arrow="tooltipArrow" ref="tooltip" :target-element="targetElement" :verticalOffset="'-3.25rem'" />
    </div>
</template>
