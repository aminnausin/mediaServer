import type { MaybeRefOrGetter, Ref } from 'vue';

import { ref, onUnmounted, toValue, watch, nextTick } from 'vue';

export function useScrollbarDetection(containerRef: Ref<HTMLElement | null>, enabled: MaybeRefOrGetter<boolean> = true, direction: 'x' | 'y' = 'y') {
    const hasScrollbar = ref(false);
    const hasScrollbarX = ref(false);
    const hasScrollbarY = ref(false);

    let resizeObserver: ResizeObserver | null = null;

    let lastWidth = -1;
    let lastHeight = -1;

    const checkScrollbar = () => {
        if (!toValue(enabled)) return;

        const element = containerRef.value;
        if (!element) return;

        const width = element.clientWidth;
        const height = element.clientHeight;

        if (width === lastWidth && height === lastHeight) return;

        lastWidth = width;
        lastHeight = height;

        const hasY = element.scrollHeight > height;
        const hasX = element.scrollWidth > width;

        hasScrollbarY.value = hasY;
        hasScrollbarX.value = hasX;
        hasScrollbar.value = direction === 'x' ? hasX : hasY;
    };

    watch(
        () => toValue(enabled),
        async (active) => {
            resizeObserver?.disconnect();
            resizeObserver = null;

            if (!active) return;

            await nextTick();

            if (!containerRef.value) return;

            checkScrollbar();

            resizeObserver = new ResizeObserver(checkScrollbar);
            resizeObserver.observe(containerRef.value);
        },
        { immediate: true },
    );

    onUnmounted(() => {
        resizeObserver?.disconnect();
    });

    return { hasScrollbar, hasScrollbarX, hasScrollbarY };
}
