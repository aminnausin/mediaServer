<script setup lang="ts">
import type { PopoverItem } from '@/types/types';

import { computed, defineAsyncComponent, onMounted, provide, useTemplateRef, watch } from 'vue';
import { ButtonBase, ButtonIcon, ButtonText } from '@/components/cedar-ui/button';
import { cn, drawer, toast } from '@aminnausin/cedar-ui';
import { ContextMenuItem } from '@/components/cedar-ui/context-menu';
import { useProfileTabs } from '@/components/profile/ProfileTabs';
import { useUserProfile } from '@/service/users/useUsers';
import { useModalStore } from '@/stores/ModalStore';
import { BasePopover } from '@/components/cedar-ui/popover';
import { useAppStore } from '@/stores/AppStore';
import { storeToRefs } from 'pinia';
import { useRoute } from 'vue-router';
import { useAuth } from '@/composables/auth/useAuth';

import FolderTabSkeleton from '@/components/folders/FolderTabSkeleton.vue';
import ProfileNavDrawer from '@/components/drawers/ProfileNavDrawer.vue';
import ProfileHeader from '@/components/profile/ProfileHeader.vue';
import ShareModal from '@/components/modals/ShareModal.vue';
import LayoutBase from '@/layouts/LayoutBase.vue';

import ProiconsMoreVertical from '~icons/proicons/more-vertical';
import ProIconsPhoto from '@/components/icons/ProIconsPhoto.vue';
import ProiconsAdd from '~icons/proicons/add';
import IconShare from '@/components/icons/IconShare.vue';
import IconEdit from '@/components/icons/IconEdit.vue';

const VALID_TABS = new Set(['overview', 'friends', 'activity']);

const modal = useModalStore();
const route = useRoute();
const username = computed(() => route.params.username?.toString());

const popover = useTemplateRef('popover');

const { isLoading: isLoadingContent, data: userProfile } = useUserProfile(username);
const { activeProfileTab, tabs, setTab } = useProfileTabs(userProfile);
const { pageTitle, selectedSideBar } = storeToRefs(useAppStore());
const { userData, isAuthenticated } = useAuth();

const ProfileOverview = defineAsyncComponent(() => import('@/components/profile/ProfileOverview.vue'));
const ProfileActivity = defineAsyncComponent(() => import('@/components/profile/ProfileActivity.vue'));
const ProfileFriends = defineAsyncComponent(() => import('@/components/profile/ProfileFriends.vue'));

const activeComponent = computed(() => {
    switch (activeProfileTab.value?.name) {
        case 'overview':
            return ProfileOverview;
        case 'activity':
            return ProfileActivity;
        case 'friends':
            return ProfileFriends;
        default:
            return null;
    }
});

const popoverItems = computed<PopoverItem[]>(() => [
    // {
    //     icon: IconEdit,
    //     text: 'Edit',
    //     action: () => modal.open(EditFolderModal, { cachedFolder: stateFolder }),
    //     hidden: !isAuthenticated.value || activeFolderTab.value?.name === 'metadata',
    // },
    {
        icon: IconShare,
        text: 'Share',
        action: () => modal.open(ShareModal, { title: 'Share Profile', shareLink: globalThis.location.href }),
    },
    { divider: true, hidden: !isAuthenticated.value },
    {
        icon: ProIconsPhoto,
        text: 'Edit Images',
        action: () => {
            // handleEditFolderImages(stateFolder.value)
        },
        hidden: !isAuthenticated.value,
    },
    // {
    //     icon: LucideWaypoints,
    //     text: 'Edit Relations',
    //     action: () => handleEditRelations(stateFolder.value),
    //     hidden: !isAuthenticated.value,
    // },
]);

const baseUrl = computed(() => (userProfile.value?.name ? `/profile/${userProfile.value.name}` : undefined));

watch(
    () => route.params.tab,
    (tab) => setTab(VALID_TABS.has(tab as string) ? (tab as string) : 'overview'),
    { immediate: true },
);

onMounted(() => {
    pageTitle.value = 'User Profile';
    selectedSideBar.value = '';
});

provide('data', userProfile);
</script>

<template>
    <LayoutBase>
        <template #content>
            <div id="content-profile" class="page-height @container flex flex-col gap-3 text-sm">
                <ProfileHeader :is-loading-content="isLoadingContent" :user-profile="userProfile">
                    <div class="z-3 flex w-full flex-col justify-between gap-4 p-3">
                        <div class="@container flex flex-wrap justify-between gap-2" v-if="!isLoadingContent">
                            <ButtonBase
                                :class="cn('h-8 gap-1 ps-0 @md:hidden')"
                                @click="
                                    drawer.open(ProfileNavDrawer, {
                                        showHeader: false,
                                        showFooter: false,
                                        payload: {
                                            tabs,
                                            baseUrl,
                                        },
                                    })
                                "
                            >
                                <ProiconsMenu class="size-4" />
                                <span class="capitalize">{{ activeProfileTab?.name ?? 'Overview' }}</span>
                            </ButtonBase>
                            <div class="bg-surface-3/50 dark:bg-surface-3 scrollbar-minimal mr-auto hidden h-fit w-fit flex-wrap gap-0.5 overflow-x-auto rounded-lg p-0.5 @md:flex">
                                <ButtonBase
                                    v-for="tab in tabs"
                                    :key="tab.name"
                                    :class="
                                        cn('h-7 rounded-md px-3 py-1 capitalize transition-colors', {
                                            'bg-surface-1 dark:bg-surface-4 text-primary-active dark:text-primary-muted shadow-sm': activeProfileTab?.name === tab.name,
                                            'text-foreground-2 hover:text-foreground-0 hover:bg-surface-1/50': activeProfileTab?.name !== tab.name,
                                        })
                                    "
                                    :to="`${baseUrl}/${tab.name}`"
                                >
                                    {{ tab.title ?? tab.name }}
                                </ButtonBase>
                            </div>
                            <div class="mb-auto flex h-8 flex-wrap gap-2 py-0.5 *:h-7 *:min-w-7 *:p-0">
                                <ButtonText class="gap-1 sm:px-2" title="Follow this user" @click="toast.error('This user does not like you')">
                                    <ProiconsAdd class="size-4" />
                                    <span class="hidden leading-none sm:block">Follow</span>
                                </ButtonText>
                                <!-- <ButtonIcon v-if="activeProfileTab?.name === 'images' && isAuthenticated" title="Edit Folder Images" @click="handleEditFolderImages(stateFolder)">
                                    <IconEdit class="size-4" />
                                </ButtonIcon>
                                <ButtonIcon v-if="activeProfileTab?.name === 'relations' && isAuthenticated" title="Edit Relations" @click="handleEditRelations(stateFolder)">
                                    <IconEdit class="size-4" />
                                </ButtonIcon>
                                <ButtonIcon
                                    v-if="activeProfileTab?.name === 'metadata' && isAuthenticated"
                                    title="Edit Folder Metadata"
                                    @click="modal.open(EditFolderModal, { cachedFolder: stateFolder })"
                                >
                                    <IconEdit class="size-4" />
                                </ButtonIcon> -->
                                <BasePopover ref="popover" popoverClass="max-w-38 p-1 text-xs" :buttonClass="'size-7 p-0'" :button-component="ButtonIcon">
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
                                                    popover?.handleClose();
                                                    popoverItem.action?.();
                                                }
                                            "
                                        />
                                    </template>
                                </BasePopover>
                            </div>
                        </div>
                        <div v-else class="flex animate-pulse justify-between gap-4 py-1.5">
                            <div class="scrollbar-minimal flex w-full flex-1 flex-wrap gap-2 overflow-x-auto">
                                <div v-for="tab in tabs" :key="tab.name" :class="['bg-foreground-1/20 h-5 rounded text-transparent select-none']">{{ tab.name }}</div>
                            </div>
                            <div class="mb-auto flex gap-1">
                                <div class="bg-foreground-1/10 size-5 rounded sm:w-19"></div>
                                <div class="bg-foreground-1/10 size-5 rounded"></div>
                            </div>
                        </div>
                    </div>
                </ProfileHeader>
                <FolderTabSkeleton v-if="isLoadingContent || !userProfile?.id" />
                <component v-else :is="activeComponent" />
            </div>
        </template>
    </LayoutBase>
</template>
