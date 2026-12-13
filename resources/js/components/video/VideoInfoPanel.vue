<script setup lang="ts">
import type { AxiosError } from 'axios';

import { computed, onMounted, ref, useTemplateRef, watch, nextTick } from 'vue';
import { handleStorageURL, toTimeSpan, formatFileSize, toPlural } from '@/service/util';
import { resetSubtitles, runRegenerateFonts } from '@/service/media/attachments';
import { getMediaDateDescription } from '@/service/media/mediaFormatter';
import { runRegenerateStoryboard } from '@/service/media/storyboard';
import { handleEditFolderImages } from '@/service/folder/folderActions';
import { ButtonIcon, ButtonText } from '@/components/cedar-ui/button';
import { handleEditMediaImages } from '@/service/media/mediaActions';
import { getUserViewCount } from '@/service/mediaAPI';
import { ContextMenuItem } from '@/components/cedar-ui/context-menu';
import { useContentStore } from '@/stores/ContentStore';
import { useModalStore } from '@/stores/ModalStore';
import { BasePopover } from '@/components/cedar-ui/popover';
import { storeToRefs } from 'pinia';
import { HoverCard } from '@/components/cedar-ui/hover-card';
import { cn, toast } from '@aminnausin/cedar-ui';
import { MediaType } from '@/types/types';
import { BadgeTag } from '@/components/cedar-ui/badge';
import { emitSeek } from '@/service/player/seekBus';
import { useRoute } from 'vue-router';
import { useAuth } from '@/composables/auth/useAuth';

import EditFolderModal from '@/components/modals/EditFolderModal.vue';
import EditMediaModal from '@/components/modals/EditMediaModal.vue';
import MediaInfoModal from '@/components/modals/MediaInfoModal.vue';
import useMetaData from '@/composables/useMetaData';
import ShareModal from '@/components/modals/ShareModal.vue';
import LazyImage from '@/components/lazy/LazyImage.vue';

import ProiconsTextFontSize from '~icons/proicons/text-font-size';
import ProiconsMoreVertical from '~icons/proicons/more-vertical';
import ProiconsInfoSquare from '~icons/proicons/info-square';
import TablerDownload from '@/components/icons/TablerDownload.vue';
import ProiconsPhoto from '~icons/proicons/photo';
import IconCaptions from '@/components/icons/IconCaptions.vue';
import IconShare from '@/components/icons/IconShare.vue';
import IconEdit from '@/components/icons/IconEdit.vue';
import IconEye from '@/components/icons/IconEye.vue';

const defaultDescription = `No description yet.`;

const props = defineProps<{ getCurrentTime: () => number }>();

const { stateVideo, stateFolder, stateDirectory } = storeToRefs(useContentStore());
const { title, description: parsedDescription, views } = useMetaData(stateVideo);

const { userData, isAuthenticated } = useAuth();

const descriptionRef = useTemplateRef('description');
const mobilePopover = useTemplateRef('mobile-popover');
const popover = useTemplateRef('popover');
const modal = useModalStore();
const route = useRoute();

const personalViewCount = ref<number | null>(null);
const isOverflowing = ref(false);
const isExpanded = ref(false);

const popoverItems = computed(() => {
    return [
        {
            icon: IconShare,
            text: 'Share',
            action: handleShare,
        },
        {
            icon: ProiconsInfoSquare,
            text: 'Metadata',
            action: handleMetadataInfo,
        },
        {
            icon: TablerDownload,
            text: 'Download',
            action: () => {
                if (stateDirectory.value.downloads_require_auth && !isAuthenticated.value) {
                    toast.error('Error', { description: 'This download requires you to login.' });
                    return;
                }

                const link = document.createElement('a');
                link.href = `/api/media/${stateVideo.value.id}/download`;
                link.setAttribute('download', '');
                link.style.display = 'none';

                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            },
            hidden: !stateDirectory.value.downloads_enabled || !stateFolder.value.series?.downloads_enabled,
            disabled: !stateVideo.value.id,
        },
        { divider: true, hidden: !isAuthenticated.value },
        {
            icon: IconEdit,
            text: 'Edit Metadata',
            action: handleEdit,
            hidden: !isAuthenticated.value,
        },
        {
            icon: ProiconsPhoto,
            text: 'Edit Images',
            action: () => handleEditMediaImages(stateVideo.value, stateDirectory.value.id),
            hidden: !isAuthenticated.value,
        },
        {
            icon: ProiconsPhoto,
            text: (stateVideo.value.storyboard ? 'Reset' : 'Build') + ' Storyboard',
            hidden: !isAuthenticated.value || stateVideo.value.metadata?.media_type === 1,
            action: handleResetStoryboard,
        },
        {
            icon: IconCaptions,
            text: 'Reset Subtitles',
            hidden: stateVideo.value.metadata?.media_type === 1 || !isAuthenticated.value,
            action: handleResetSubtitles,
        },
        {
            icon: ProiconsTextFontSize,
            text: `${stateVideo.value.fonts?.length || stateVideo.value.metadata?.fonts_scanned_at ? 'Reset' : 'Build'} Fonts`,
            hidden: stateVideo.value.metadata?.media_type === 1 || !isAuthenticated.value || stateVideo.value.subtitles.length === 0,
            action: handleResetFonts,
        },
    ];
});

const mediaTypeDescription = computed(() => {
    return stateVideo.value?.metadata?.media_type === MediaType.AUDIO || stateFolder.value?.is_majority_audio ? 'Track' : 'Video';
});

const mediaDateDescription = computed(() => getMediaDateDescription(stateVideo.value));

const handleShare = () => {
    if (!stateVideo.value.id) {
        toast.error('ID Missing');
        return;
    }

    modal.open(ShareModal, {
        title: `Share ${mediaTypeDescription.value}`,
        shareLink: `${document.location.origin}${route.path}?video=${stateVideo.value.id}`,
        defaultTimestamp: props.getCurrentTime(),
    });
};

const handleMetadataInfo = () => {
    if (!stateVideo.value.id) {
        toast.error('ID Missing');
        return;
    }
    const metadataInfo = stateVideo.value.metadata ? { titleTooltip: `UUID: ${stateVideo.value.metadata.uuid}` } : {};

    modal.open(MediaInfoModal, {
        title: `${mediaTypeDescription.value} Metadata`,
        mediaResource: stateVideo.value,
        ...metadataInfo,
    });
};

const handleEdit = () => {
    if (!stateVideo.value.id) {
        toast.error('ID Missing');
        return;
    }

    const metadataInfo = stateVideo.value.metadata ? { titleTooltip: `UUID: ${stateVideo.value.metadata.uuid}` } : {};
    modal.open(EditMediaModal, {
        title: `Edit ${mediaTypeDescription.value} Metadata`,
        mediaResource: stateVideo.value,
        ...metadataInfo,
    });
};

const handleResetSubtitles = () => {
    if (!stateVideo.value.metadata?.id) {
        toast.error('ID Missing');
        return;
    }
    toast.promise(resetSubtitles(stateVideo.value.metadata.id), {
        loading: 'Resetting Subtitles',
        loadingDescription: `Clearing subtitle cache`,
        success: 'Subtitles Reset!',
        error: 'Failed to reset subtitles',
        errorDescription: (err) => {
            const axiosErr = err as AxiosError<{ message?: string }>;
            return axiosErr.response?.data?.message ?? axiosErr.message;
        },
    });
};

const handleResetFonts = () => {
    if (!stateVideo.value.metadata?.id) {
        toast.error('ID Missing');
        return;
    }

    void runRegenerateFonts(stateVideo.value.id, stateVideo.value.metadata.id);
};

const handleResetStoryboard = () => {
    if (!stateVideo.value.metadata?.id) {
        toast.error('ID Missing');
        return;
    }

    void runRegenerateStoryboard(stateVideo.value.id, stateVideo.value.metadata.id);
};

function handleSeek(seconds: number) {
    emitSeek(seconds);
}

function checkOverflow() {
    if (!descriptionRef.value) return;
    isOverflowing.value = descriptionRef.value.scrollHeight > descriptionRef.value.clientHeight;
}

watch(
    () => stateVideo.value,
    async (current, prev) => {
        if (current.id !== prev?.id) {
            isExpanded.value = false;
        }

        if (!isAuthenticated.value || !stateVideo.value.metadata) {
            personalViewCount.value = null;
            return;
        }

        if (current.view_count !== prev?.view_count) {
            const { data } = await getUserViewCount(stateVideo.value.metadata.id);
            personalViewCount.value = Number.isNaN(Number.parseInt(data)) ? null : Number.parseInt(data);
        }
    },
    { immediate: true, deep: true },
);

watch(
    () => userData.value,
    () => {
        if (!isAuthenticated.value) personalViewCount.value = null;
    },
);

watch([() => stateVideo.value.description, () => isExpanded.value], (values, oldValues) => {
    nextTick(() => checkOverflow());
    if (!values[1] && oldValues[0]) {
        document.getElementById('mp4-info-panel')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
});

onMounted(() => {
    checkOverflow();
});
</script>

<template>
    <section
        class="dark:bg-primary-dark-800/70 text-foreground-0 group bg-surface-2 z-1 flex w-full scroll-mt-16 flex-wrap gap-4 rounded-lg p-3 text-sm shadow-sm sm:bg-neutral-50"
        id="mp4-info-panel"
        aria-labelledby="mp4-title"
    >
        <div id="mp4-header-mobile" aria-labelledby="mp4-title-mobile" class="flex w-full flex-wrap items-center gap-1 gap-x-2 sm:hidden">
            <HoverCard
                class="min-w-10 flex-1"
                :disabled="!!title && stateVideo.name === stateVideo.title"
                :content="!title ? 'No file was found at this location' : `File: ${stateVideo.name}.${stateVideo.path.split('.').at(-1)}`"
                :content-title="title"
                :hover-card-delay="400"
                :hover-card-leave-delay="300"
            >
                <template #trigger>
                    <h2
                        id="mp4-title-mobile"
                        :class="['truncate text-xl capitalize', { 'my-auto h-5 w-full animate-pulse rounded-full bg-neutral-300 dark:bg-neutral-700': !stateVideo.id }]"
                        :title="stateVideo.name === stateVideo.title && !!title ? `Title: ${stateVideo.title}` : ''"
                    >
                        {{ !stateVideo.id ? '' : (title ?? '[File Not Found]') }}
                    </h2>
                </template>
            </HoverCard>

            <BasePopover
                ref="mobile-popover"
                class="sm:hidden"
                popoverClass="max-w-36 p-1 rounded-md text-xs"
                :buttonClass="'p-1 size-6 ring-inset'"
                :button-component="ButtonIcon"
            >
                <template #buttonIcon>
                    <ProiconsMoreVertical class="size-4" />
                </template>
                <template #content>
                    <ContextMenuItem
                        v-for="popoverItem in popoverItems.filter((itm) => !itm.hidden)"
                        v-bind="popoverItem"
                        :key="popoverItem.text"
                        :action="
                            () => {
                                if (!popoverItem.action) return;
                                mobilePopover?.handleClose();
                                popoverItem.action();
                            }
                        "
                    />
                </template>
            </BasePopover>

            <ul class="flex max-h-5 w-full flex-wrap gap-1 gap-y-4 overflow-clip [overflow-clip-margin:4px] *:*:shadow-sm **:flex **:items-center **:text-xs sm:hidden">
                <template v-if="stateVideo.metadata">
                    <li>
                        <BadgeTag :class="cn('meta-badge gap-0.5', { 'pe-1': isAuthenticated && personalViewCount })">
                            <HoverCard
                                v-if="isAuthenticated"
                                class="flex items-center gap-0.5"
                                :content="personalViewCount ? `You've watched this ${personalViewCount} time${toPlural(personalViewCount)}` : `You haven't watched this yet`"
                            >
                                <template #trigger>
                                    {{ views }}
                                    <IconEye v-if="personalViewCount" class="size-4" />
                                </template>
                            </HoverCard>
                            <span v-else>
                                {{ views }}
                            </span>
                        </BadgeTag>
                    </li>

                    <li>
                        <HoverCard :class="'shadow-none!'">
                            <template #trigger>
                                <BadgeTag v-if="stateVideo.metadata.resolution_height" :label="stateVideo.metadata.resolution_height + 'p'" :class="'meta-badge shadow-sm'" />
                                <BadgeTag v-else :label="formatFileSize(stateVideo.file_size ?? 0)" :class="'meta-badge shadow-sm'" />
                            </template>
                            <template #content>
                                <p class="text-foreground-1" v-if="stateVideo.metadata.resolution_height">
                                    Resolution: {{ `${stateVideo.metadata.resolution_width}x${stateVideo.metadata.resolution_height}` }}
                                </p>
                                <p class="text-foreground-1" v-if="stateVideo.file_size">Size: {{ formatFileSize(stateVideo.file_size) }}</p>
                                <p class="text-foreground-1">Codec: {{ stateVideo.metadata.codec ?? 'Unknown' }}</p>
                            </template>
                        </HoverCard>
                    </li>
                </template>
                <li v-if="stateVideo.file_modified_at">
                    <HoverCard :content="mediaDateDescription" :class="'shadow-none!'">
                        <template #trigger>
                            <BadgeTag
                                class="shadow-sm"
                                :title="toTimeSpan(stateVideo.file_modified_at, '')"
                                :label="toTimeSpan(stateVideo.file_modified_at, '')"
                                :class="'meta-badge'"
                            />
                        </template>
                    </HoverCard>
                </li>

                <li v-if="stateVideo.metadata?.codec">
                    <BadgeTag :title="`Media Codec: ${stateVideo.metadata?.codec}`" :label="stateVideo.metadata?.codec" :class="'meta-badge uppercase'" />
                </li>
            </ul>
        </div>
        <div id="mp4-folder-info" class="xs:block aspect-2-3 relative hidden h-32 overflow-clip rounded-md shadow-md ring-1 ring-gray-900/5">
            <LazyImage
                id="folder-thumbnail"
                class="aspect-2-3 content-auto xs:[contain-intrinsic-size:auto_128px] h-full object-cover"
                alt="Folder Cover Art"
                fetchpriority="high"
                loading="eager"
                :src="stateFolder?.series?.poster_image?.path ?? handleStorageURL(stateFolder?.series?.thumbnail_url) ?? '/storage/thumbnails/default.webp'"
            />

            <div class="absolute right-1 bottom-1 space-y-1.5 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100">
                <ButtonIcon class="size-7 p-0 shadow-md" title="Folder Details" :to="`/${stateFolder.category_id}/${stateFolder.title}/details`">
                    <template #icon>
                        <ProiconsInfoSquare class="size-5" />
                    </template>
                </ButtonIcon>
                <template v-if="isAuthenticated">
                    <ButtonIcon class="size-7 p-0 shadow-md" title="Edit Folder Images" @click="handleEditFolderImages(stateFolder)">
                        <template #icon>
                            <ProiconsPhoto class="size-5" />
                        </template>
                    </ButtonIcon>
                    <ButtonIcon
                        class="size-7 p-0 shadow-md"
                        title="Edit Folder Metadata"
                        @click="modal.open(EditFolderModal, { cachedFolder: stateFolder, titleTooltip: `UUID: ${stateFolder.series?.uuid}` })"
                    >
                        <template #icon>
                            <IconEdit class="size-5" />
                        </template>
                    </ButtonIcon>
                </template>
            </div>
        </div>
        <div class="group flex w-full min-w-0 flex-1 flex-col gap-2">
            <header class="hidden w-full justify-between gap-2 sm:flex">
                <HoverCard
                    :disabled="!!title && stateVideo.name === stateVideo.title"
                    :content="!title ? 'No file was found at this location' : `File: ${stateVideo.name}.${stateVideo.path.split('.').at(-1)}`"
                    :content-title="title"
                    :hover-card-delay="400"
                    :hover-card-leave-delay="300"
                    class="flex-1 overflow-hidden"
                >
                    <template #trigger>
                        <h2
                            id="mp4-title"
                            :class="['truncate text-xl capitalize', { 'suspense-rounded h-6': stateVideo.id < 1 }, { 'h-8': stateVideo.id > 1 }]"
                            :title="stateVideo.name === stateVideo.title && !!title ? `Title: ${stateVideo.title}` : ''"
                        >
                            {{ stateVideo.id < 1 ? '' : (title ?? '[File Not Found]') }}
                        </h2>
                    </template>
                </HoverCard>
                <div class="flex h-8 w-fit justify-end gap-2 select-none *:ring-inset lg:min-w-32">
                    <ButtonText v-if="isAuthenticated" aria-label="edit details" title="Edit Metadata" @click="handleEdit">
                        <span class="text-nowrap">Edit Metadata</span>
                    </ButtonText>

                    <BasePopover
                        ref="popover"
                        class="hidden sm:block"
                        popoverClass="max-w-38 p-1 rounded-md text-xs"
                        :buttonClass="'ring-inset size-8 p-0'"
                        :button-component="ButtonIcon"
                    >
                        <template #buttonIcon>
                            <ProiconsMoreVertical class="size-5" />
                        </template>
                        <template #content>
                            <ContextMenuItem
                                v-for="popoverItem in popoverItems.filter((itm) => itm.text !== 'Edit Metadata' && !itm.hidden)"
                                v-bind="popoverItem"
                                :key="popoverItem.text"
                                :action="
                                    () => {
                                        if (!popoverItem.action) return;
                                        popover?.handleClose();
                                        popoverItem.action();
                                    }
                                "
                            />
                        </template>
                    </BasePopover>
                </div>
            </header>
            <article :class="['text-foreground-1 flex w-full flex-1 flex-col justify-between gap-1', { 'max-h-32': !isExpanded }]">
                <div
                    :class="[
                        'overflow-clip whitespace-pre-wrap',
                        { 'h-20 sm:h-10': !isExpanded && isOverflowing }, // h-16 and 2.5rem on big screens if show more button exists and not expanded
                        { 'h-25.5 sm:h-15': !isExpanded && !isOverflowing }, // otherwise, fill space... I think this makes sense?
                    ]"
                    ref="description"
                    id="media-description"
                >
                    <template v-if="stateVideo.description && parsedDescription">
                        <span v-for="(segment, i) in parsedDescription" :key="i">
                            <template v-if="segment.type === 'timestamp' && segment.seconds !== undefined">
                                <a
                                    :href="`?video=${stateVideo.id}&t=${segment.seconds}`"
                                    @click.prevent="handleSeek(segment.seconds)"
                                    class="text-primary dark:text-foreground-0 hover:underline"
                                    :title="`Seek to ${segment.seconds}`"
                                >
                                    {{ segment.raw }}
                                </a>
                            </template>
                            <template v-else>
                                {{ segment.text }}
                            </template>
                        </span>
                    </template>
                    <template v-else>
                        {{ defaultDescription }}
                    </template>
                </div>
                <ButtonText
                    v-if="isOverflowing || isExpanded"
                    @click="isExpanded = !isExpanded"
                    :class="['hocus:text-foreground-0 block h-auto w-fit p-0 transition-colors', { 'leading-none': !isExpanded }]"
                    :title="isExpanded ? 'Hide expanded description' : 'Show expanded description'"
                    :variant="'ghost'"
                    :aria-expanded="isExpanded"
                    aria-controls="media-description"
                >
                    {{ isExpanded ? 'Show less' : '...more' }}
                </ButtonText>
                <div class="flex w-full flex-1 items-end justify-between gap-2">
                    <div class="hidden h-5.5 items-center justify-start gap-1 *:cursor-default sm:flex">
                        <template v-if="personalViewCount">
                            <HoverCard :content="`You have viewed this ${personalViewCount} time${personalViewCount == 1 ? '' : 's'}`">
                                <template #trigger>
                                    <div class="hover:text-primary group/views flex cursor-default items-center justify-start gap-1 transition-colors">
                                        <span class="text-nowrap lowercase">{{ views }}</span>
                                        <IconEye class="mt-0.5 size-4" />
                                    </div>
                                </template>
                            </HoverCard>
                        </template>
                        <template v-else>
                            <span class="lowercase">{{ views }}</span>
                        </template>
                        <template v-if="stateVideo.metadata">
                            <span>|</span>
                            <HoverCard>
                                <template #trigger>
                                    <span class="xs:block hover:text-primary hidden text-start text-nowrap transition-colors">
                                        <template v-if="stateVideo.metadata?.resolution_height">
                                            {{ `${stateVideo.metadata.resolution_height}p` }}
                                        </template>
                                        <template v-else>
                                            {{ formatFileSize(stateVideo.file_size ?? 0) }}
                                        </template>
                                    </span>
                                </template>
                                <template #content>
                                    <p class="text-foreground-1" v-if="stateVideo.metadata?.resolution_width">
                                        Resolution: {{ `${stateVideo.metadata.resolution_width}x${stateVideo.metadata.resolution_height}` }}
                                    </p>
                                    <p class="text-foreground-1" v-if="stateVideo.file_size">Size: {{ formatFileSize(stateVideo.file_size) }}</p>
                                    <p class="text-foreground-1">Codec: {{ stateVideo.metadata?.codec ?? 'Unknown' }}</p>
                                </template>
                            </HoverCard>
                        </template>
                        <template v-if="stateVideo.file_modified_at">
                            <span>|</span>
                            <HoverCard :content="mediaDateDescription">
                                <template #trigger>
                                    <span class="hover:text-primary text-start text-nowrap transition-colors">
                                        {{ toTimeSpan(stateVideo.file_modified_at, '') }}
                                    </span>
                                </template>
                            </HoverCard>
                        </template>
                    </div>
                    <div class="flex max-h-5.5 max-w-full flex-wrap justify-end gap-1 overflow-clip text-end [overflow-clip-margin:4px]">
                        <BadgeTag v-for="(tag, index) in stateVideo?.video_tags" :key="index" :label="tag.name" />
                    </div>
                </div>
            </article>
        </div>
    </section>
</template>
<style lang="css" scoped>
@reference '@css/app.css';
.meta-badge {
    @apply h-5.5 bg-neutral-800 opacity-70 transition-opacity hover:text-white hover:opacity-100 dark:bg-neutral-900 dark:hover:bg-neutral-600/90;
}
</style>
