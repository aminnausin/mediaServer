<script setup lang="ts">
import type { ProfileResource } from '@/contracts/users.ts';

import { toFormattedDate, toTimeSpan } from '@/service/util';
import { computed } from 'vue';

import ResourceTab from '@/components/resources/ResourceTab.vue';
import LazyImage from '@/components/lazy/LazyImage.vue';

import ProIconsPhotoOff from '@/components/icons/ProIconsPhotoOff.vue';

const props = defineProps<{ isLoadingContent: boolean; userProfile?: ProfileResource }>();

const profilePicture = computed(() => {
    const defaultAvatar =
        !props.userProfile?.name || props.userProfile?.name[0] === 'a'
            ? '/storage/avatars/default.jpg'
            : `https://ui-avatars.com/api/?name=${props.userProfile?.name[0]}&amp;color=7F9CF5&amp;background=random`;
    if (!props.userProfile?.name) return defaultAvatar;

    return props.userProfile.avatar ?? defaultAvatar;
});
</script>
<template>
    <ResourceTab class="h-fit w-full gap-0 p-0">
        <div
            class="ring-r-default/5 flex min-h-52 items-end overflow-clip rounded-t-xl bg-cover bg-center text-white ring-1 lg:h-64 2xl:h-72"
            alt="banner"
            :style="{
                'background-image': `url(${isLoadingContent ? '' : (userProfile?.banner_image?.path ?? 'https://s4.anilist.co/file/anilistcdn/user/banner/b6792701-mBLPRvzr3xPL.jpg')})`,
            }"
        >
            <div v-if="!isLoadingContent && userProfile?.id" class="flex w-full flex-wrap items-end gap-4 bg-linear-to-b from-transparent to-neutral-950/40 p-3 text-center">
                <LazyImage
                    alt="avatar"
                    class="mx-auto aspect-square w-24 min-w-24 rounded-full object-cover 2xl:w-32"
                    :wrapper-class="'relative h-fit w-fit mx-auto'"
                    :src="profilePicture"
                />
                <div class="text-centre flex flex-1 flex-wrap items-end justify-center gap-1 sm:pb-2">
                    <h2 class="w-full text-2xl font-semibold text-balance capitalize sm:flex-1 sm:text-left">{{ userProfile.display_name ?? userProfile.name }}</h2>
                    <p v-if="userProfile.created_at" class="text-sm" :title="toFormattedDate(userProfile.created_at)">
                        Member since: {{ toTimeSpan(userProfile.created_at || '', '') }}
                    </p>
                </div>
            </div>
            <div v-else class="flex w-full flex-wrap items-end gap-4 bg-linear-to-b from-transparent to-neutral-950/40 p-3 text-center">
                <div class="bg-surface-3 mx-auto flex aspect-square w-24 min-w-24 items-center justify-center rounded-full 2xl:w-32">
                    <ProIconsPhotoOff class="text-foreground-1 dark:text-foreground-0 size-6 animate-pulse" />
                </div>

                <div class="text-centre flex flex-1 animate-pulse flex-wrap items-end justify-center gap-1 sm:justify-between sm:pb-2">
                    <div
                        class="xs:mx-10 dark:bg-foreground-3/60 h-8 w-full rounded-md bg-white/80 text-2xl text-balance capitalize sm:mx-0 sm:max-w-40 sm:flex-1 sm:text-left"
                    ></div>
                    <div class="bg-foreground-4/60 dark:bg-foreground-3/80 h-4 w-20 rounded-full sm:h-3 sm:w-12"></div>
                </div>
            </div>
        </div>
        <slot> </slot>
    </ResourceTab>
</template>
