<script setup lang="ts">
import type { SubtitleResource } from '@/types/resources';
import type { PopoverItem } from '@/types/types';
import type { Ref } from 'vue';

import { computed, inject, nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue';
import { runRegenerateFonts } from '@/service/media/attachments';
import { useContentStore } from '@/stores/ContentStore';
import { useAppStore } from '@/stores/AppStore';
import { storeToRefs } from 'pinia';
import { cn, toast } from '@aminnausin/cedar-ui';
import { round } from 'lodash-es';

import useOctopusRenderer from '@/components/video/subtitles/OctopusRenderer';
import VideoPopoverSlider from '@/components/video/popover/VideoPopoverSlider.vue';
import VideoPopoverItem from '@/components/video/popover/VideoPopoverItem.vue';
import VideoPopover from '@/components/video/popover/VideoPopover.vue';

import ProIconsTextHighlightColorOff from '@/components/icons/ProIconsTextHighlightColorOff.vue';
import ProIconsTextHighlightColor from '~icons/proicons/text-highlight-color';
import ProiconsTextFontSize from '~icons/proicons/text-font-size';
import ProiconsCheckmark from '~icons/proicons/checkmark';
import IconCaptionsOff from '@/components/icons/IconCaptionsOff.vue';
import IconCaptions from '@/components/icons/IconCaptions.vue';

interface PlayerSubtitlesProps {
    videoButtonOffset: number;
    usingPlayerModernUI?: boolean;
    getCurrentTime: () => number;
    buttonAttributes?: Record<string, any>;
}

const { instantiateOctopus, clearOctopus, debouncedResetOctopusCache, resizeOctopus } = useOctopusRenderer();

//#region Shared State
const { useEmbeddedFonts: useFonts } = storeToRefs(useAppStore());
const { stateVideo } = storeToRefs(useContentStore());
const player = inject<Ref<HTMLVideoElement>>('player');
const props = defineProps<PlayerSubtitlesProps>();
//#endregion

//#region Local State
const currentSubtitleTrack = ref<SubtitleResource>();
const currentSubtitleTrackUrl = computed<string>(() => buildSubtitleUrl(currentSubtitleTrack.value));

const isShowingSubtitles = ref(false);
const subtitleSizeMultiplier = ref(1);
const subtitleSizeMin = 0.5;
const subtitleSizeMax = 2;
const subtitleSizeDelta = 0.1;

const subtitlesPopover = useTemplateRef('subtitles-popover');

const playerSubtitleItems = computed<PopoverItem[]>(() => {
    const items: PopoverItem[] = stateVideo.value.subtitles.map((track) => {
        const isCurrentTrack = isShowingSubtitles.value && currentSubtitleTrack.value?.id === track.id;

        const lang = track.language ?? 'und';
        const isDefault = track.is_default ? '[default]' : null;
        const isForced = track.is_forced ? '[forced]' : null;
        const isExternal = track.track_id === 0 ? '[external]' : '';
        const codec = track.codec ?? 'und';

        const capitalisedLang = lang.length > 1 ? lang[0].toUpperCase() + lang.slice(1) : lang;

        const text = [capitalisedLang, isDefault, isForced, isExternal].filter(Boolean).join(' ');
        return {
            icon: IconCaptions,
            text,
            title: [text, `Title: ${track.title ?? 'und'}`, `Track: ${track.track_id}`, `Codec: ${codec}`].join('\n'),
            selected: isCurrentTrack,
            selectedIcon: ProiconsCheckmark,
            selectedIconStyle: 'text-primary',
            action: () => {
                handleSubtitles(track);
            },
        };
    });

    const toggleFonts: PopoverItem = {
        icon: useFonts.value ? ProIconsTextHighlightColor : ProIconsTextHighlightColorOff,
        text: 'Custom Fonts',
        selected: useFonts.value,
        selectedIcon: ProiconsCheckmark,
        selectedIconStyle: 'text-primary',
        action: async () => {
            useFonts.value = !useFonts.value;
            if (!stateVideo.value.metadata?.fonts_scanned_at && stateVideo.value.metadata?.id && items.length > 0 && useFonts.value) {
                await runRegenerateFonts(stateVideo.value.id, stateVideo.value.metadata?.id);
            }
        },
    };

    const subtitlesOff: PopoverItem = {
        icon: IconCaptionsOff,
        text: 'Off',
        selected: !isShowingSubtitles.value,
        selectedIcon: ProiconsCheckmark,
        selectedIconStyle: 'text-primary',
        action: clearSubtitles,
    };

    return [toggleFonts, { divider: true }, subtitlesOff, ...items].filter(Boolean);
});

const defaultSubtitleTrack = computed<SubtitleResource | undefined>(() => {
    const subtitles = stateVideo.value.subtitles;
    if (!subtitles.length) return undefined;

    return subtitles.find((s) => s.is_default) ?? subtitles[0];
});

const handleSizeChange = (_: Event, dir: number = 0) => {
    if (dir === 0) return;

    subtitleSizeMultiplier.value = round(Math.max(Math.min(Number.parseFloat(`${subtitleSizeMultiplier.value}`) + subtitleSizeDelta * dir, subtitleSizeMax), subtitleSizeMin), 2);
};

const handleSizeWheel = (event: WheelEvent) => {
    event.preventDefault();

    handleSizeChange(new Event('SizeChange'), event.deltaY < 0 ? 1 : -1);
};

//#endregion

//#region Functions

/**
 * Handle Subtitles Toggle
 * @param track -> Defaults to first available subtitle only if not currently showing anything
 */
const handleSubtitles = (track?: SubtitleResource, reloadCurrentTrack = false, showToast = true) => {
    const nextTrack = track ?? (isShowingSubtitles.value ? undefined : defaultSubtitleTrack.value);

    isShowingSubtitles.value = !!nextTrack;
    if (!reloadCurrentTrack) subtitlesPopover.value?.handleClose();

    // If no change, don't bother calculating anything
    if (currentSubtitleTrack.value?.id === nextTrack?.id && currentSubtitleTrack.value?.metadata_uuid === nextTrack?.metadata_uuid && !reloadCurrentTrack) return;

    currentSubtitleTrack.value = nextTrack;

    if (!player?.value || !nextTrack) {
        clearSubtitles();
        return;
    }

    if (nextTrack.codec !== 'ass') {
        clearOctopus();
        void handleNativeSubtitles(nextTrack);
        return;
    }

    let fontDescription: string | undefined;

    if (useFonts.value && !stateVideo.value.fonts?.length) {
        switch (stateVideo.value.metadata?.fonts_scanned_at) {
            case '...scanning':
                fontDescription = 'Scanning for custom fonts...';
                break;
            case null:
            case undefined:
            case '':
                fontDescription = "Custom fonts aren't available yet\nUse “Build Fonts” in the menu to generate them";
                break;
            default:
                fontDescription = 'No custom fonts were found in this file';
                break;
        }
    }
    void instantiateOctopus(nextTrack, props.getCurrentTime, stateVideo.value.metadata?.frame_rate, useFonts.value ? stateVideo.value.fonts : [], fontDescription, showToast);
    hideNativeTracks();
};

const handleNativeSubtitles = async (nextTrack: SubtitleResource) => {
    if (!player?.value) return;

    const existingTrack = player.value.querySelector('track[kind="subtitles"]') as HTMLTrackElement;
    const currentUrl = currentSubtitleTrackUrl.value;

    if (existingTrack && existingTrack.src === currentUrl && existingTrack.track) {
        existingTrack.track.mode = isShowingSubtitles.value ? 'showing' : 'hidden';
        return;
    }

    if (existingTrack) {
        if (existingTrack.track) existingTrack.track.mode = 'disabled';
        existingTrack.remove();
        await nextTick();
    }

    const track = document.createElement('track');
    const trackTitle = nextTrack.title ? `Title: ${nextTrack.title}` : `Track: ${nextTrack.track_id}`;

    track.kind = 'subtitles';
    track.label = nextTrack.title ?? nextTrack.language ?? 'und';
    track.srclang = nextTrack.language ?? 'und';
    track.src = currentSubtitleTrackUrl.value;
    track.default = false;
    track.track.mode = 'hidden';

    track.addEventListener('error', () => {
        toast.error('Failed to load subtitles', { description: trackTitle });
        console.error('Failed to load subtitle track:', currentUrl);
    });

    track.addEventListener('load', () => {
        toast.success('Loaded subtitles', { description: trackTitle });
        track.track.mode = isShowingSubtitles.value ? 'showing' : 'hidden';
    });

    player.value.appendChild(track);
};

/**
 * Set subtitles to blank.
 */
const clearSubtitles = () => {
    clearOctopus();
    currentSubtitleTrack.value = undefined;
    isShowingSubtitles.value = false;
    subtitlesPopover.value?.handleClose();
    hideNativeTracks();
};

const hideNativeTracks = () => {
    if (!player?.value) return;
    for (const textTrack of player.value.textTracks) {
        textTrack.mode = 'disabled';
    }
};

const buildSubtitleUrl = (subtitle?: SubtitleResource): string => {
    if (!subtitle) return '';

    const { metadata_uuid, track_id, language, codec } = subtitle;
    const languageSlug = track_id === 0 ? `.${language}` : '';
    const extension = codec === 'ass' ? '.ass' : '.vtt';
    return `/data/subtitles/${metadata_uuid}/${track_id}${languageSlug}${extension}`;
};

watch(
    () => useFonts.value,
    () => {
        if (!isShowingSubtitles.value || !currentSubtitleTrack.value) {
            return;
        }

        handleSubtitles(currentSubtitleTrack.value, true);
    },
);

watch(
    () => ({
        id: stateVideo.value.id,
        fonts: stateVideo.value.fonts,
    }),
    (current, previous) => {
        if (!isShowingSubtitles.value || !currentSubtitleTrack.value || !useFonts.value) {
            return;
        }

        if (current.id !== previous.id) return;
        handleSubtitles(currentSubtitleTrack.value, true, false);
    },
);

onMounted(() => {
    window.addEventListener('resize', debouncedResetOctopusCache);
});

onUnmounted(() => {
    window.removeEventListener('resize', debouncedResetOctopusCache);
    player?.value?.querySelector('track[kind="subtitles"]')?.remove();
    clearSubtitles();
});

//#endregion
defineExpose({
    handleSubtitles,
    clearSubtitles,
    resizeOctopus,
    isShowingSubtitles,
    defaultSubtitleTrack,
    currentSubtitleTrack,
    currentSubtitleTrackUrl,
    subtitleSizeMultiplier,
    subtitlesPopover,
});
</script>
<template>
    <VideoPopover
        ref="subtitles-popover"
        :margin="80"
        :player="player"
        :popoverClass="cn('max-w-42! rounded-lg h-fit')"
        :button-attributes="{
            'target-element': player,
            'use-tooltip': !subtitlesPopover?.popoverOpen,
            offset: videoButtonOffset,
            class: 'p-1',
            'aria-pressed': isShowingSubtitles,
            ...buttonAttributes,
        }"
        :title="buttonAttributes?.['title'] ?? 'Subtitles'"
    >
        <template #buttonIcon>
            <IconCaptions v-if="isShowingSubtitles" class="*:stroke-1.5 size-4" />
            <IconCaptionsOff v-else class="*:stroke-1.5 size-4" />
        </template>
        <template #content>
            <section
                :class="[
                    'scrollbar-minimal group/popover-items flex h-fit max-h-21 flex-col overflow-y-auto transition-transform md:max-h-[calc(45cqh-6rem)] lg:max-h-[calc(80cqh-6rem)] 2xl:max-h-[calc(45cqh-6rem)]',
                    { 'pe-0.5': playerSubtitleItems.length > 3 },
                ]"
            >
                <VideoPopoverSlider
                    v-if="playerSubtitleItems.length > 1 && currentSubtitleTrack && currentSubtitleTrack?.codec !== 'ass'"
                    v-model="subtitleSizeMultiplier"
                    :text="`Font Size`"
                    :shortcut="`${Math.round(subtitleSizeMultiplier * 100)}%`"
                    :icon="ProiconsTextFontSize"
                    :min="0.5"
                    :max="2"
                    :step="0.1"
                    :default-value="1"
                    :action="handleSizeChange"
                    :wheel-action="handleSizeWheel"
                    :title="'Change Subtitle Font Size'"
                />
                <VideoPopoverItem v-for="(item, index) in playerSubtitleItems" :key="index" v-bind="item" :class="{ '*:truncate': !item.divider }" />
            </section>
        </template>
    </VideoPopover>
</template>
<style lang="css">
.libassjs-canvas-parent {
    z-index: var(--subtitles-z-index, 5);
    position: static !important;
}
</style>
