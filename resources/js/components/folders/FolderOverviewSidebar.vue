<script setup lang="ts">
import { formatFileSize, toFormattedDate, toFormattedDuration, toTimeSpan } from '@/service/util';
import { computed, useTemplateRef } from 'vue';
import { useScrollbarDetection } from '@/composables/design/useScrollbarDetection';
import { useContentStore } from '@/stores/ContentStore';
import { storeToRefs } from 'pinia';
import { cn } from '@aminnausin/cedar-ui';

import FolderInfoRow from '@/components/folders/FolderInfoRow.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';

const folderDatesScrollContainer = useTemplateRef('folder-dates');
const folderInfoScrollContainer = useTemplateRef('folder-info');

const { hasScrollbar: folderDatesHasScrollbar } = useScrollbarDetection(folderDatesScrollContainer, true, 'x');
const { hasScrollbar: folderInfoHasScrollbar } = useScrollbarDetection(folderInfoScrollContainer, true, 'x');
const { stateFolder, isStateFolderAudio: isAudio } = storeToRefs(useContentStore());

const totalViews = computed(() => stateFolder?.value.videos.reduce((acc, vid) => acc + (vid.view_count ?? 0), 0) ?? 0);
const totalDuration = computed(() => stateFolder.value.videos.reduce((acc, vid) => acc + (vid.duration ?? 0), 0));
const avgDuration = computed(() => totalDuration.value / (stateFolder.value.file_count || 1));

const watchProgress = computed(() => `${stateFolder.value.videos.reduce((acc, vid) => acc + (vid.completion_count ? 1 : 0), 0)}/${stateFolder.value.file_count}`);

const userInfoRows = computed(() => [
    {
        title: 'Progress',
        tooltip: `You have completed ${watchProgress.value} ${stateFolder.value.is_majority_audio ? 'track' : 'video'}s`,
        value: watchProgress.value,
    },
    { title: 'Views', value: totalViews },
]);
</script>

<template>
    <div class="flex w-full flex-col gap-2 @[40rem]:max-w-40">
        <ResourceTab class="hidden @[40rem]:flex">
            <div :class="cn('scrollbar-minimal flex flex-col gap-x-4 gap-y-2 overflow-x-auto', { 'pb-2': folderInfoHasScrollbar })">
                <!-- Personal -->
                <FolderInfoRow v-for="row in userInfoRows" v-bind="row" :key="row.title" />
            </div>
        </ResourceTab>
        <ResourceTab>
            <div :class="cn('scrollbar-minimal flex gap-x-4 gap-y-2 overflow-x-auto @[40rem]:flex-col', { 'pb-2': folderInfoHasScrollbar })" ref="folder-info">
                <!-- Personal -->
                <div class="contents @[40rem]:hidden">
                    <FolderInfoRow v-for="row in userInfoRows" v-bind="row" :key="row.title" />
                </div>

                <!-- Files -->
                <template v-if="stateFolder.series?.episodes">
                    <FolderInfoRow v-if="stateFolder.series?.seasons" :title="isAudio ? 'Discs' : 'Seasons'" :value="stateFolder.series?.seasons" />
                    <FolderInfoRow
                        :title="isAudio ? 'Tracks' : 'Episodes'"
                        :value="stateFolder.file_count < stateFolder.series.episodes ? `${stateFolder.file_count}/${stateFolder.series?.episodes}` : stateFolder.series.episodes"
                        :tooltip="stateFolder.file_count < stateFolder.series.episodes ? `${stateFolder.series?.episodes - stateFolder.file_count} files missing` : undefined"
                    />
                </template>
                <FolderInfoRow title="Files" :value="stateFolder.file_count" />

                <FolderInfoRow title="Total Size" :value="formatFileSize(stateFolder.total_size)" />
                <FolderInfoRow title="Total Duration" :value="totalDuration > 0 ? toFormattedDuration(totalDuration) : undefined" />
                <FolderInfoRow title="Avg Duration" :value="avgDuration > 0 ? toFormattedDuration(avgDuration) : undefined" />

                <!-- Metadata -->
                <FolderInfoRow v-if="stateFolder.series?.rating !== null" title="Average Score" :value="`${stateFolder.series?.rating}%`" />
                <FolderInfoRow
                    v-if="stateFolder.series?.studio"
                    :title="isAudio ? 'Album Artist' : 'Studios'"
                    :value="stateFolder.series?.studio.replaceAll(/\s*;\s*/g, '\n').trim()"
                    valueClass="text-wrap whitespace-pre-wrap"
                />
                <FolderInfoRow v-if="stateFolder.series?.started_at" title="Start Date" :value="stateFolder.series?.started_at" />
                <FolderInfoRow v-if="stateFolder.series?.ended_at" title="End Date" :value="stateFolder.series?.ended_at" />
                <FolderInfoRow v-if="stateFolder.series?.folder_tags?.length" title="Tags">
                    <div class="flex gap-x-2 gap-y-0.5 *:w-fit *:max-w-full *:truncate @[40rem]:flex-col">
                        <div class="text-foreground-1 text-xs" :title="tag.name" v-for="tag in stateFolder.series?.folder_tags" :key="tag.id">{{ tag.name }}</div>
                    </div>
                </FolderInfoRow>
            </div>
        </ResourceTab>
        <ResourceTab>
            <div :class="cn('scrollbar-minimal flex gap-x-4 gap-y-2 overflow-x-auto @[40rem]:flex-col', { 'pb-2': folderDatesHasScrollbar })" ref="folder-dates">
                <!-- Timestamps  -->
                <FolderInfoRow
                    v-if="stateFolder.scanned_at"
                    title="First Scanned"
                    :value="toTimeSpan(stateFolder.scanned_at, '')"
                    :tooltip="toFormattedDate(stateFolder.scanned_at)"
                />
                <FolderInfoRow
                    v-if="stateFolder.series?.updated_at"
                    title="Last Updated"
                    :value="toTimeSpan(stateFolder.series?.updated_at, '')"
                    :tooltip="toFormattedDate(stateFolder.series?.updated_at)"
                />
                <FolderInfoRow
                    v-if="stateFolder.series?.edited_at"
                    title="Last Edited"
                    :value="toTimeSpan(stateFolder.series?.edited_at, '')"
                    :tooltip="toFormattedDate(stateFolder.series?.edited_at)"
                />
            </div>
        </ResourceTab>
    </div>
</template>
