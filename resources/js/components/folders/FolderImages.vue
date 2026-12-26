<script setup lang="ts" generic="T extends ImageType">
import type { FolderResource, ImageResource, ImageType, SeriesResource } from '@/contracts/media';
import type { ComputedRef } from 'vue';

import { ButtonBase, ButtonText } from '@/components/cedar-ui/button';
import { computed, inject, ref } from 'vue';
import { usePreviewGenerator } from '@/service/editor/usePreviewGenerator';
import { toPlural } from '@/service/util.ts';
import { cn } from '@aminnausin/cedar-ui';

import ProiconsArrowSync from '~icons/proicons/arrow-sync';
import ProIconsPhotoOff from '@/components/icons/ProIconsPhotoOff.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';
import ImageCard from '@/components/cards/data/ImageCard.vue';

const primaryIds = inject<ComputedRef<Record<T, number>>>('primaryImageIds');
const isAudio = inject<ComputedRef<boolean>>('isAudio');
const folder = inject<ComputedRef<FolderResource>>('data');
const data = inject<ComputedRef<SeriesResource>>('series');

const activeFilters = computed<ImageType[]>(() => ['poster', 'banner', 'preview']);
const filteredImages = computed(() => (data?.value.images ?? []).filter((i) => i.type === filteredType.value && !i.replaced_at));
const replacedImages = computed(() => (data?.value.images ?? []).filter((i) => i.type === filteredType.value && i.replaced_at));

const filteredType = ref<ImageType>(activeFilters.value[0]);
const filteredPrimaryId = computed(() => primaryIds?.value?.[filteredType.value as T]);

const isShowingReplaced = ref(false);

const { generate, isGenerating } = usePreviewGenerator();

const generatePreview = async () => {
    if (!folder?.value || !data?.value.images) return;

    const path = await generate(`/${folder.value.category_id}/${folder.value.id}`);
    if (!path) return;

    const images = data.value.images;
    const index = images.findIndex((i) => i.type === 'preview' && !i.replaced_at);
    const image: ImageResource = { id: images[index]?.id ?? -1, source: 'generated', type: 'preview', path };

    if (index === -1) images.push(image);
    else images.splice(index, 1, image);
};
</script>
<template>
    <ResourceTab :class="{ 'flex-1': filteredImages.length === 0 }">
        <div class="bg-surface-3/50 dark:bg-surface-3 flex w-fit gap-0.5 rounded-lg p-0.5 text-xs">
            <ButtonBase
                v-for="filter in activeFilters"
                :key="filter"
                :class="
                    cn('h-7 rounded-md px-3 py-1 capitalize transition-colors', {
                        'bg-surface-1 dark:bg-surface-4 text-primary-active dark:text-primary-muted shadow-sm': filter === filteredType,
                        'text-foreground-2 hover:text-foreground-0 hover:bg-surface-1/50': filter !== filteredType,
                    })
                "
                @click="filteredType = filter"
            >
                {{ filter }}
            </ButtonBase>
        </div>

        <div class="xms:text-sm @container flex flex-1 flex-col gap-4 text-xs">
            <div
                v-if="filteredImages.length > 0"
                :class="[
                    'grid w-full grid-cols-1 gap-2',
                    { '@4xl:grid-cols-4': filteredImages.length >= 4, '@[42rem]:grid-cols-3': filteredImages.length > 2, '@sm:grid-cols-2': filteredImages.length >= 2 },
                ]"
            >
                <ImageCard v-for="image in filteredImages" :data="image" :key="image.id" :is-read-only="true" :is-primary="image.id == filteredPrimaryId" :is-folder="true" />
            </div>
            <div v-else class="text-foreground-1 my-auto flex w-full items-center justify-center gap-1 py-8 tracking-widest">
                <ProIconsPhotoOff class="size-6" />
                <span> No images yet </span>
            </div>

            <template v-if="replacedImages.length > 0">
                <div class="text-foreground-2 flex w-full items-center justify-between gap-2 text-xs">
                    <ButtonText
                        :variant="'ghost'"
                        type="button"
                        class="hover:text-foreground-0 duration-input h-fit gap-1 bg-transparent! p-0 uppercase transition-colors"
                        @click="isShowingReplaced = !isShowingReplaced"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="size-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            :class="'size-3 shrink-0'"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        {{ isShowingReplaced ? 'Hide' : 'Show' }} deleted
                    </ButtonText>
                    <p>{{ replacedImages.length }} image{{ toPlural(replacedImages.length) }}</p>
                </div>

                <div
                    v-if="isShowingReplaced"
                    :class="[
                        'grid w-full grid-cols-1 gap-2',
                        {
                            '@4xl:grid-cols-4': filteredImages.length >= 4,
                            '@[42rem]:grid-cols-3': filteredImages.length > 2,
                            '@sm:grid-cols-2': filteredImages.length >= 2,
                            'max-h-none': isShowingReplaced,
                        },
                    ]"
                >
                    <ImageCard v-for="image in replacedImages" :key="image.id" :data="image" :is-audio="isAudio" :is-read-only="true" :is-folder="true" />
                </div>
            </template>
            <div v-if="folder?.id && filteredType === 'preview'" class="flex w-full justify-end">
                <ButtonBase
                    variant="transparent"
                    type="button"
                    class="text-foreground-2 hover:text-foreground-0 xs:max-h-none xs:px-1 max-h-6 gap-1.5 p-0 text-xs transition-colors"
                    @click="generatePreview"
                    :disabled="isGenerating"
                >
                    <ProiconsArrowSync :class="['size-3.5', { 'animate-spin': isGenerating }]" /> {{ filteredImages.length === 0 ? 'Generate' : 'Regenerate' }} preview
                </ButtonBase>
            </div>
        </div>
    </ResourceTab>
</template>
