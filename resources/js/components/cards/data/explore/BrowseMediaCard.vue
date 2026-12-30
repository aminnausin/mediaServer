<script setup lang="ts">
import type { VideoResource } from '@/contracts/media';

import { computed, useAttrs } from 'vue';
import { MediaType } from '@/types/types';
import { FLAGS } from '@/config/featureFlags';
import { cn } from '@aminnausin/cedar-ui';

import PlayerOSDBase from '@/components/video/OSD/PlayerOSDBase.vue';
import VideoPreview from '@/components/video/VideoPreview.vue';

import CircumPlay1 from '~icons/circum/play-1';

defineOptions({ inheritAttrs: false });

const props = defineProps<{ media: VideoResource; forceAudio?: boolean; eagerLoad?: boolean }>();
const attrs = useAttrs();

const parsedAttrs = computed(() => {
    const { class: attrsClass, ...rest } = attrs;
    return { class: attrsClass, base: rest };
});

const mediaUrl = computed(() => {
    if (!props.media.url) return '/';

    const url = new URL(props.media.url, window.location.origin);

    if (props.media.progress_offset && props.media.metadata?.media_type === MediaType.VIDEO && props.media.progress_percentage !== 100) {
        url.searchParams.set('t', String(props.media.progress_offset));
    }

    return url.pathname + url.search;
});

const scrollIntoView = (e: FocusEvent) => {
    (e.currentTarget as HTMLElement).scrollIntoView({
        inline: 'nearest',
        block: 'nearest',
    });
};
</script>

<template>
    <RouterLink
        :to="mediaUrl"
        :class="
            cn(
                'group relative flex w-56 shrink-0 snap-start flex-col gap-2 rounded-md',
                'focus-within:outline-none',
                'data-card hover:data-card-hover',
                'content-auto',
                forceAudio ? '[contain-intrinsic-size:160px_200px]' : '[contain-intrinsic-size:224px_166px]',
                { 'rounded-none bg-transparent shadow-none': FLAGS.USE_TRANSPARENT_HOME_CARDS },
                parsedAttrs.class,
            )
        "
        v-bind="parsedAttrs.base"
        @focus="scrollIntoView"
    >
        <div :class="cn('relative overflow-clip rounded-t-md shadow-sm', { 'rounded-b-md': FLAGS.USE_TRANSPARENT_HOME_CARDS })">
            <VideoPreview
                :data="media"
                :data-active="false"
                :eager-load="eagerLoad"
                :poster-url="media.metadata?.poster_image?.path"
                :is-audio="media.metadata?.media_type === MediaType.AUDIO"
                :is-folder-majority-audio="forceAudio"
                :class="cn('size-full dark:bg-neutral-950/80')"
                :wrapper-class="cn('peer', forceAudio ? 'aspect-square' : 'aspect-video')"
            />
            <div
                :class="
                    cn(
                        'duration-input h-1 opacity-0 transition-opacity',
                        'dark:bg-primary-dark-800/70 dark:odd:bg-primary-dark-600 absolute bottom-0 left-0 w-full bg-neutral-50 odd:bg-neutral-100',
                        {
                            'opacity-100': media.progress_percentage,
                            'peer-hover:opacity-0': media.metadata?.media_type === MediaType.VIDEO && media.storyboard,
                        },
                    )
                "
            >
                <div
                    :class="
                        cn(
                            'playback-progress-bar flex h-full',
                            'duration-input mt-auto bg-neutral-300 opacity-80 transition-[translate,opacity,margin] dark:bg-neutral-700 dark:opacity-60',
                        )
                    "
                    :title="`Progress: ${media.progress_percentage}%`"
                >
                    <div
                        :class="cn('bg-foreground-3 duration-input mt-auto h-full w-full transition-[background-color]', 'playback-progress-fill')"
                        :style="{ width: `${media.progress_percentage}%` }"
                    ></div>
                </div>
            </div>
            <div :class="cn('absolute right-0 bottom-1 size-7')">
                <div
                    :class="
                        cn(
                            'pointer-events-auto size-6 opacity-0',
                            'origin-center scale-80',
                            'duration-input transition-[opacity,scale]',
                            'group-hover:scale-100 group-hover:opacity-100 hover:scale-110 active:scale-95',
                            'group-focus-within:scale-100 group-focus-within:opacity-100',
                        )
                    "
                >
                    <PlayerOSDBase
                        class="group-focus-within:text-primary-muted duration-input size-full stroke-[0.5] p-0 transition-[color,stroke-width] group-focus-within:stroke-[1.5]"
                    >
                        <CircumPlay1 class="ms-px size-4" stroke="currentColor" />
                    </PlayerOSDBase>
                </div>
            </div>
        </div>
        <div :class="cn('flex w-full flex-col text-xs', { 'px-2 pb-2': !FLAGS.USE_TRANSPARENT_HOME_CARDS })">
            <slot name="title">
                <p class="truncate group-hover:underline" :title="media.title">
                    {{ media.title }}
                </p>
            </slot>
            <slot />
        </div>
    </RouterLink>
</template>
<style lang="css" scoped>
.data-card {
    &:hover .playback-progress-bar {
        opacity: 1;
    }

    &:hover .playback-progress-fill {
        background-color: var(--color-primary-muted);
    }
}

.dark .data-card:hover .playback-progress-fill {
    background-color: var(--color-primary-active);
}
</style>
