<script setup lang="ts">
import type { HTMLAttributes, ImgHTMLAttributes } from 'vue';

import { computed, nextTick, onBeforeUnmount, onMounted, ref, useAttrs, useTemplateRef, watch } from 'vue';
import { SvgSpinners90RingWithBg } from '@/components/cedar-ui/icons';
import { decode } from 'blurhash';
import { cn } from '@aminnausin/cedar-ui';

import ProIconsPhotoOff from '@/components/icons/ProIconsPhotoOff.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        src?: string;
        alt?: string;
        fetchPriority?: ImgHTMLAttributes['fetchpriority'];
        blurhashClass?: HTMLAttributes['class'];
        wrapperClass?: HTMLAttributes['class'];
        imageClass?: HTMLAttributes['class'];
        animate?: boolean;
        blurhash?: string;
        rootMargin?: string;
        style?: HTMLAttributes['style'];
        eager?: boolean;
    }>(),
    {
        rootMargin: '144px',
        animate: true,
    },
);

const attrs = useAttrs();

const containerRef = useTemplateRef<HTMLDivElement>('imageContainer');
const canvasRef = useTemplateRef<HTMLCanvasElement>('canvas');
const imgRef = useTemplateRef<HTMLImageElement>('img');

const isVisible = ref(props.eager);
const isLoading = ref(props.eager && !!props.src);
const isLoaded = ref(false);
const isError = ref(false);
const isSettled = ref(false); // fade finished, the blurhash canvas is no longer needed
const hashFailed = ref(false);

let observer: IntersectionObserver | null = null;

const activeSrc = computed(() => (isVisible.value ? props.src : undefined));

const SIZE = 16;

const drawBlurhash = () => {
    const canvas = canvasRef.value;
    if (!canvas || !props.blurhash) return;

    try {
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Blurhash canvas failed to load');

        canvas.width = SIZE;
        canvas.height = SIZE;

        const pixels = decode(props.blurhash, SIZE, SIZE);
        const imageData = ctx.createImageData(SIZE, SIZE);
        imageData.data.set(pixels);
        ctx.putImageData(imageData, 0, 0);
    } catch {
        // fall back to spinner
        hashFailed.value = true;
    }
};

const reveal = () => {
    isVisible.value = true;
    isLoading.value = !!props.src;
};

const setupObserver = () => {
    observer?.disconnect();
    observer = null;

    if (!containerRef.value || typeof IntersectionObserver === 'undefined') return reveal();

    // starts loading image when within {rootMargin} of the viewport and kills observer
    observer = new IntersectionObserver(
        (entries) => {
            if (!entries.some((e) => e.isIntersecting)) return;
            reveal();
            observer?.disconnect();
            observer = null;
        },
        { rootMargin: props.rootMargin },
    );

    observer.observe(containerRef.value);
};

const onLoaded = () => {
    isLoading.value = false;
    isError.value = false;
    isLoaded.value = true;
    if (!props.animate) isSettled.value = true;
};

const onTransitionEnd = (e: TransitionEvent) => {
    if (e.propertyName === 'opacity' && isLoaded.value) isSettled.value = true;
};

watch([canvasRef, () => props.blurhash], drawBlurhash, { flush: 'post' });

watch(
    () => props.src,
    () => {
        isError.value = false;
        isLoaded.value = false;
        isSettled.value = false;
        if (isVisible.value) isLoading.value = !!props.src;
    },
);

onMounted(() => {
    if (!props.eager) setupObserver();

    const img = imgRef.value;
    if (img?.complete && img.naturalWidth) {
        onLoaded();
        isSettled.value = true;
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
    observer = null;
});
</script>
<template>
    <div ref="imageContainer" :class="cn('relative block h-full w-full', wrapperClass)">
        <canvas
            v-if="blurhash"
            ref="canvas"
            v-show="!isError"
            :class="cn('absolute inset-0 z-0 h-full w-full object-cover', $attrs.class)"
            aria-hidden="true"
            tabindex="-1"
            :style="style"
        />
        <div v-else-if="!blurhash || hashFailed" v-show="src && isLoading && !isError" class="absolute inset-0 flex items-center justify-center">
            <SvgSpinners90RingWithBg class="size-4" />
        </div>
        <div v-show="isError && !isLoading" class="absolute inset-0 flex flex-wrap items-center justify-center gap-1 p-2 pb-6 text-center text-xs">
            <ProIconsPhotoOff class="size-5" /><span> Image failed to load ({{ alt }}) </span>
        </div>
        <img
            ref="img"
            v-bind="attrs"
            decoding="async"
            :fetchpriority="fetchPriority"
            :alt="isError || !isLoaded ? '' : alt"
            :src="activeSrc"
            :class="cn('lazy-image relative', { 'transition-opacity duration-300 ease-in-out': animate }, { loaded: isLoaded }, imageClass)"
            :style="style"
            @load="onLoaded"
            @error="
                isError = true;
                isLoading = false;
            "
            @transitionend="onTransitionEnd"
        />
    </div>
</template>
<style lang="css" scoped>
.lazy-image {
    opacity: 0;
}

.lazy-image.loaded {
    opacity: 1;
    /* What was this z-index for I have no clue */
    /* z-index: 1; */
}
</style>
