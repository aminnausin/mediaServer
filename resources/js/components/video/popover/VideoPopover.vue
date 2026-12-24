<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch, type ComponentPublicInstance } from 'vue';
import { OnClickOutside } from '@vueuse/components';
import { UseFocusTrap } from '@vueuse/integrations/useFocusTrap/component';
import { cn } from '@aminnausin/cedar-ui';

import VideoButton from '@/components/video/button/VideoButton.vue';

const props = withDefaults(
    defineProps<{
        disabled?: boolean;
        buttonClass?: string;
        popoverClass?: string;
        buttonAttributes?: { [key: string]: any };
        verticalOffsetPixels?: number;
        verticalOffset?: number;
        forcePopoverPosition?: 'top' | 'bottom';
        player?: HTMLVideoElement;
        margin?: number;
        popoverArrow?: boolean;
        title?: string;
    }>(),
    {
        title: 'Settings',
        disabled: false,
        margin: 40,
        popoverArrow: false,
    },
);

const popoverOpen = ref(false);
const popoverPosition = ref<'top' | 'bottom'>(props.forcePopoverPosition ?? 'top');
const popoverAdjustment = ref('');
const popoverHeight = ref(0);

const popover = useTemplateRef('popover');
const popoverButton = useTemplateRef<ComponentPublicInstance>('popoverButton');
const popoverArrowRef = useTemplateRef('popoverArrowRef');

const resizeTimeout = ref<null | number>(null);

async function popoverHeightCalculate() {
    if (!popover.value) return;
    popover.value.$el.classList.add('invisible');
    popoverOpen.value = true;

    await nextTick();
    popoverHeight.value = popover.value.$el.offsetHeight;
    popoverOpen.value = false;
    popover.value.$el.classList.remove('invisible');
}

const adjustPopoverPosition = () => {
    if (!popover.value || !popoverButton.value) return;
    let adjustment = 0;

    const el = popover.value.$el;
    const { right } = el.getBoundingClientRect();
    const width = el.offsetWidth;
    const popoverRect = { left: right - width, right, width };

    const viewportWidth = props.player?.width ?? window.innerWidth;

    if (viewportWidth > popoverRect.width + props.margin * 2 && viewportWidth - popoverRect.right - props.margin < 0) {
        adjustment = viewportWidth - popoverRect.right - props.margin;
    } else if (viewportWidth > popoverRect.width + props.margin * 2 && popoverRect.left <= props.margin) {
        adjustment = props.margin * 2;
    } else {
        return;
    }

    popover.value.$el.style.left = `${adjustment}px;`;
    if (popoverArrowRef.value) {
        popoverArrowRef.value.style.left = `${popoverRect.width - props.margin / 2 + popoverArrowRef.value.offsetWidth / 2}px`;
    }
};

const handleClickOutside = (event: PointerEvent) => {
    if (popoverButton.value?.$el?.contains(event.target as Node)) return;
    handleClose();
};

const handleClose = () => {
    popoverOpen.value = false;
};

defineExpose({ handleClose, popoverOpen });

watch(
    () => popoverOpen.value,
    async (value) => {
        if (value) {
            await nextTick();
            adjustPopoverPosition();
            document.getElementById('width')?.focus();
        }
    },
);

onMounted(() => {
    globalThis.setTimeout(function () {
        void popoverHeightCalculate();
    }, 100);
});

onUnmounted(() => {
    if (resizeTimeout.value) {
        clearTimeout(resizeTimeout.value);
    }
});
</script>
<template>
    <VideoButton
        ref="popoverButton"
        aria-haspopup="menu"
        v-bind="buttonAttributes"
        :class="cn(buttonClass, { 'text-primary-muted dark:text-primary': popoverOpen })"
        :disabled="disabled"
        :title="title"
        @click="popoverOpen = !popoverOpen"
    >
        <template #icon>
            <slot name="buttonIcon">
                <svg class="size-4" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path
                        d="M5.5 3C4.67157 3 4 3.67157 4 4.5C4 5.32843 4.67157 6 5.5 6C6.32843 6 7 5.32843 7 4.5C7 3.67157 6.32843 3 5.5 3ZM3 5C3.01671 5 3.03323 4.99918 3.04952 4.99758C3.28022 6.1399 4.28967 7 5.5 7C6.71033 7 7.71978 6.1399 7.95048 4.99758C7.96677 4.99918 7.98329 5 8 5H13.5C13.7761 5 14 4.77614 14 4.5C14 4.22386 13.7761 4 13.5 4H8C7.98329 4 7.96677 4.00082 7.95048 4.00242C7.71978 2.86009 6.71033 2 5.5 2C4.28967 2 3.28022 2.86009 3.04952 4.00242C3.03323 4.00082 3.01671 4 3 4H1.5C1.22386 4 1 4.22386 1 4.5C1 4.77614 1.22386 5 1.5 5H3ZM11.9505 10.9976C11.7198 12.1399 10.7103 13 9.5 13C8.28967 13 7.28022 12.1399 7.04952 10.9976C7.03323 10.9992 7.01671 11 7 11H1.5C1.22386 11 1 10.7761 1 10.5C1 10.2239 1.22386 10 1.5 10H7C7.01671 10 7.03323 10.0008 7.04952 10.0024C7.28022 8.8601 8.28967 8 9.5 8C10.7103 8 11.7198 8.8601 11.9505 10.0024C11.9668 10.0008 11.9833 10 12 10H13.5C13.7761 10 14 10.2239 14 10.5C14 10.7761 13.7761 11 13.5 11H12C11.9833 11 11.9668 10.9992 11.9505 10.9976ZM8 10.5C8 9.67157 8.67157 9 9.5 9C10.3284 9 11 9.67157 11 10.5C11 11.3284 10.3284 12 9.5 12C8.67157 12 8 11.3284 8 10.5Z"
                        fill="currentColor"
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                    ></path>
                </svg>
            </slot>
        </template>
    </VideoButton>
    <Teleport defer to="#player-controls">
        <Transition
            enter-active-class="transition-[opacity,scale] duration-200 ease-out motion-reduce:transition-opacity"
            enter-from-class="opacity-0 motion-safe:scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition-[opacity,scale] duration-150 ease-in motion-reduce:transition-opacity"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 motion-safe:scale-95"
        >
            <UseFocusTrap
                v-if="popoverOpen"
                :class="
                    cn(
                        'dark scrollbar-dark absolute right-2 z-7 w-75 max-w-lg overflow-clip rounded-md border border-neutral-700/10 bg-neutral-800/90 py-1 shadow-xs backdrop-blur-xs',
                        verticalOffset ? `bottom-${verticalOffset}` : `bottom-16`, // This wont generate classes
                        popoverPosition === 'bottom' ? 'origin-top' : 'origin-bottom',
                        popoverClass,
                    )
                "
                ref="popover"
                :options="{ allowOutsideClick: true }"
            >
                <OnClickOutside @trigger="handleClickOutside" @keydown.esc="popoverOpen = false" tabindex="-1" :class="'w-full'">
                    <div
                        v-show="popoverArrow && popoverPosition == 'bottom'"
                        ref="popoverArrowRef"
                        :class="
                            cn(
                                'absolute left-1/2 inline-block w-5 -translate-x-2 overflow-hidden',
                                popoverPosition === 'bottom' ? 'top-0 mt-px -translate-y-2.5' : 'bottom-0 mb-px translate-y-2.5',
                            )
                        "
                    >
                        <div
                            :class="`size-2.5 transform rounded-xs border-l border-neutral-700/10 bg-neutral-900/80 ${popoverPosition === 'bottom' ? 'origin-bottom-left rotate-45 border-t' : 'origin-top-left -rotate-45 border-b'} `"
                        ></div>
                    </div>
                    <slot name="content">
                        <div class="grid gap-4">
                            <div class="space-y-2">
                                {{ popoverAdjustment }}
                                <h4 class="leading-none font-medium">Dimensions</h4>
                                <p class="text-foreground-1 text-sm">Set the dimensions for the layer.</p>
                            </div>
                            <div class="grid gap-2">
                                <div class="grid grid-cols-3 items-center gap-4">
                                    <label class="text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70" for="width">Width</label
                                    ><input
                                        class="border-input ring-offset-background placeholder:text-foreground-1 col-span-2 flex h-8 w-full rounded-md border bg-transparent px-3 py-2 text-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:ring-2 focus-visible:ring-neutral-400 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                        id="width"
                                        value="100%"
                                    />
                                </div>
                                <div class="grid grid-cols-3 items-center gap-4">
                                    <label class="text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70" for="maxWidth">Max. width</label
                                    ><input
                                        class="border-input ring-offset-background placeholder:text-foreground-1 col-span-2 flex h-8 w-full rounded-md border bg-transparent px-3 py-2 text-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:ring-2 focus-visible:ring-neutral-400 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                        id="maxWidth"
                                        value="300px"
                                    />
                                </div>
                                <div class="grid grid-cols-3 items-center gap-4">
                                    <label class="text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70" for="height">Height</label
                                    ><input
                                        class="border-input ring-offset-background placeholder:text-foreground-1 col-span-2 flex h-8 w-full rounded-md border bg-transparent px-3 py-2 text-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:ring-2 focus-visible:ring-neutral-400 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                        id="height"
                                        value="25px"
                                    />
                                </div>
                                <div class="grid grid-cols-3 items-center gap-4">
                                    <label class="text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70" for="maxHeight">Max. height</label
                                    ><input
                                        class="border-input ring-offset-background placeholder:text-foreground-1 col-span-2 flex h-8 w-full rounded-md border bg-transparent px-3 py-2 text-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:ring-2 focus-visible:ring-neutral-400 focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                                        id="maxHeight"
                                        value="none"
                                    />
                                </div>
                            </div>
                        </div>
                    </slot>
                </OnClickOutside>
            </UseFocusTrap>
        </Transition>
    </Teleport>
</template>
