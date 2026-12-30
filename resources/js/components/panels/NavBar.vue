<script setup lang="ts">
import type { Component } from 'vue';

import { useReactiveBreakpoints } from '@/service/breakpoints/useReactiveBreakpoints';
import { useDropdownMenuItems } from '@/components/panels/DropdownMenuItems';
import { RouterLink, useRoute } from 'vue-router';
import { computed, ref, watch } from 'vue';
import { NavButton, NavLink } from '@/components/cedar-ui/button-nav';
import { getScreenSizeRank } from '@/service/util';
import { useTranscript } from '@/components/video/transcript/useTranscript';
import { DropdownMenu } from '@/components/cedar-ui/dropdown-menu';
import { useAuthStore } from '@/stores/AuthStore';
import { useAppStore } from '@/stores/AppStore';
import { storeToRefs } from 'pinia';
import { ButtonBase } from '@/components/cedar-ui/button';
import { cn, drawer } from '@aminnausin/cedar-ui';

import FolderDetailsSidebarDrawer from '@/components/drawers/FolderDetailsSidebarDrawer.vue';
import ExploreRightSidebarDrawer from '@/components/drawers/ExploreRightSidebarDrawer.vue';
import VideoSidebarDrawer from '@/components/drawers/VideoSidebarDrawer.vue';
import ToggleLightMode from '@/components/inputs/ToggleLightMode.vue';
import SidebarDrawer from '@/components/drawers/SidebarDrawer.vue';
import LazyImage from '@/components/lazy/LazyImage.vue';

import MaterialSymbolsLightHistory from '~icons/material-symbols-light/history';
import ProiconsSparkle2 from '~icons/proicons/sparkle-2';
import CircumMonitor from '~icons/circum/monitor';
import ProiconsMenu from '~icons/proicons/menu';
import IconFolder from '@/components/icons/IconFolder.vue';

import ProiconsTextAlignLeft from '~icons/proicons/text-align-left';

const { dropdownItems, dropdownItemsAuth } = useDropdownMenuItems();
const { userData, isLoadingUserData } = storeToRefs(useAuthStore());
const { pageTitle, selectedSideBar } = storeToRefs(useAppStore());
const { cycleSideBar } = useAppStore();

const { isDesktop } = useReactiveBreakpoints();

const route = useRoute();

const showDropdown = ref(false);

const historySidebar = computed(() => {
    switch (route.name) {
        case 'home':
            return VideoSidebarDrawer;
        case 'folder-details':
            return FolderDetailsSidebarDrawer;
        case 'explore':
            return ExploreRightSidebarDrawer;
        default:
            return undefined;
    }
});

const toggleDropdown = () => {
    showDropdown.value = !showDropdown.value;
};

const toggleRightSidebar = (sidebar: 'feed' | 'folders' | 'history', drawerComponent: Component = SidebarDrawer) => {
    cycleSideBar(sidebar, 'list-card');

    if (selectedSideBar.value !== sidebar) return;

    if (getScreenSizeRank() < 3 && drawerComponent) {
        drawer.open(drawerComponent, {
            showHeader: false,
            showFooter: false,
            onClose: () => {
                cycleSideBar(sidebar, 'list-card');
            },
        });
    }
};

// Hardcoded could be much better elsewhere
const toggleLeftSidebar = (sidebar: 'dashboard' | 'settings' | 'config') => {
    cycleSideBar(sidebar, 'left-card', false);

    if (selectedSideBar.value !== sidebar) return;

    if (getScreenSizeRank() < 3) {
        drawer.open(SidebarDrawer, {
            showHeader: false,
            showFooter: false,
            onClose: () => {
                cycleSideBar(sidebar, 'left-card');
            },
        });
    }
};

const { isShowingTranscript } = useTranscript();

watch(isDesktop, (now) => {
    const currentSidebar = selectedSideBar.value;

    drawer.close('programmatic');

    if (!now) {
        cycleSideBar();
        return;
    }

    switch (route.name) {
        case 'home':
            toggleRightSidebar(currentSidebar === 'history' ? 'history' : 'folders', VideoSidebarDrawer);
            break;
        case 'explore':
            toggleRightSidebar(currentSidebar === 'history' ? 'history' : 'feed', ExploreRightSidebarDrawer);
            break;
        case 'folder':
            toggleRightSidebar('folders', FolderDetailsSidebarDrawer);
            break;
        case 'config':
            toggleLeftSidebar('config');
            break;
        case 'settings':
        case 'preferences':
            toggleLeftSidebar('settings');
            break;
        case 'dashboard':
            toggleLeftSidebar('dashboard');
            break;
        default:
            cycleSideBar();
            break;
    }
});
</script>

<template>
    <nav id="page-navbar" class="z-20 flex flex-wrap justify-between gap-2 py-1">
        <RouterLink to="/explore" title="Explore Content" class="group my-auto flex shrink-0 items-center rounded-md">
            <img src="/logo.svg" alt="Logo" class="ease size-5 transition-transform duration-200 group-hover:scale-120 sm:size-5.5" />
        </RouterLink>

        <div class="flex w-full flex-1 truncate">
            <h1 id="folder-title" class="truncate rounded-md px-0.5 text-2xl capitalize ring-inset focus-within:ring-2">
                <RouterLink
                    v-if="$route.name === 'home'"
                    :to="`${$route.path}/details`"
                    title="Return to folder home page"
                    class="hover:text-primary dark:hover:text-primary-muted focus:outline-none"
                >
                    {{ pageTitle }}
                </RouterLink>
                <template v-else>{{ pageTitle }}</template>
            </h1>
        </div>

        <div id="user-options" class="group relative inline-block shrink-0" data-dropdown-toggle="user-dropdown">
            <DropdownMenu :dropdownOpen="showDropdown" @toggleDropdown="showDropdown = false" :drop-down-items="userData?.id ? dropdownItemsAuth : dropdownItems" class="mt-12">
                <template #trigger>
                    <ButtonBase
                        id="user-header"
                        type="button"
                        title="Toggle navigation menu"
                        class="hover:text-primary dark:hover:text-primary-muted flex h-8 cursor-pointer items-center justify-center gap-2 rounded-md p-0 text-2xl capitalize"
                        aria-haspopup="menu"
                        aria-controls="user-dropdown"
                        :aria-expanded="showDropdown ? 'true' : 'false'"
                        @click="toggleDropdown"
                    >
                        <h2 id="user-name" class="hidden truncate sm:block" :class="[{ 'suspense-rounded bg-surface-2 h-5 w-32': isLoadingUserData }]">
                            {{ isLoadingUserData ? '' : (userData?.display_name ?? userData?.name) || 'Guest' }}
                        </h2>

                        <LazyImage
                            :wrapper-class="'size-fit'"
                            class="ring-primary dark:ring-primary-active aspect-square size-7 rounded-full object-cover shadow-sm ring-[1.5px] dark:ring-2"
                            :src="userData?.avatar ?? '/storage/avatars/default.jpg'"
                            alt="profile"
                        />
                    </ButtonBase>
                </template>
            </DropdownMenu>
        </div>

        <div class="ml-auto flex flex-wrap items-center justify-end gap-1 sm:w-auto sm:max-w-sm sm:shrink-0 sm:flex-nowrap sm:justify-normal">
            <span id="video-navbar" class="flex items-center gap-1 antialiased">
                <NavButton
                    title="Toggle Transcript"
                    :label="'Transcript'"
                    :active="selectedSideBar === 'transcript'"
                    :class="cn('transition-reveal overflow-hidden p-0', selectedSideBar === 'transcript' ? 'mx-0 w-8 opacity-100' : 'pointer-events-none -mx-0.5 w-0 opacity-0')"
                    :tabindex="selectedSideBar === 'transcript' ? 0 : -1"
                    @click="isShowingTranscript = false"
                >
                    <ProiconsTextAlignLeft class="size-6" stroke-width="0.0" />
                </NavButton>
                <NavButton
                    v-if="$route.name === 'home' || $route.name === 'folder-details'"
                    @click="toggleRightSidebar('folders', $route.name === 'home' ? VideoSidebarDrawer : FolderDetailsSidebarDrawer)"
                    :label="'folders'"
                    :active="selectedSideBar == 'folders'"
                    title="Toggle folder browser"
                    class="p-0"
                >
                    <IconFolder class="size-6" stroke-width="0.0" />
                </NavButton>
                <NavButton
                    v-if="$route.name === 'explore'"
                    @click="toggleRightSidebar('feed', ExploreRightSidebarDrawer)"
                    :label="'activity feed'"
                    :active="selectedSideBar == 'feed'"
                    title="Toggle activity feed"
                    class="p-0"
                >
                    <ProiconsSparkle2 class="size-6 *:stroke-1 dark:*:stroke-[1.5]" />
                </NavButton>
                <NavButton
                    v-if="($route.name === 'home' || $route.name === 'explore' || $route.name === 'folder-details') && userData"
                    @click="toggleRightSidebar('history', historySidebar)"
                    :label="'history'"
                    :active="selectedSideBar === 'history'"
                    title="Toggle recent watch history"
                    class="p-0"
                >
                    <MaterialSymbolsLightHistory class="size-6" stroke-width="0.25" stroke="currentColor" />
                </NavButton>
                <NavButton
                    v-if="$route.name === 'dashboard'"
                    @click="toggleLeftSidebar('dashboard')"
                    :label="'dashboard'"
                    :active="selectedSideBar === 'dashboard'"
                    title="Toggle dashboard menu"
                    class="p-0"
                >
                    <ProiconsMenu height="20" width="20" />
                </NavButton>
                <NavButton
                    v-if="$route.name === 'settings' || $route.name === 'preferences'"
                    @click="toggleLeftSidebar('settings')"
                    :label="'settings'"
                    :active="selectedSideBar === 'settings'"
                    title="Toggle settings menu"
                    class="p-0"
                >
                    <ProiconsMenu height="20" width="20" />
                </NavButton>
                <NavButton
                    v-if="$route.name === 'config'"
                    @click="toggleLeftSidebar('config')"
                    :label="'config'"
                    :active="selectedSideBar === 'config'"
                    title="Toggle config menu"
                    class="p-0"
                >
                    <ProiconsMenu height="20" width="20" />
                </NavButton>
                <NavLink v-if="$route.name != 'home'" label="home" to="/" title="Return to home library" class="p-0">
                    <CircumMonitor class="size-6 *:stroke-current *:stroke-[0.2]" />
                </NavLink>
            </span>
            <ToggleLightMode class="dark:hover:border-primary w-17 border-gray-900/5 shadow-sm" />
        </div>
        <hr class="text-hr block w-full shrink-0" />
    </nav>
</template>
