<script setup lang="ts">
import { computed, watch } from 'vue';
import { useProfileTabs } from '@/components/profile/ProfileTabs';
import { useUserProfile } from '@/service/users/useUsers';
import { BaseDrawer } from '@/components/cedar-ui/drawer';
import { useDrawer } from '@aminnausin/cedar-ui';
import { useRoute } from 'vue-router';

import DashboardSidebarCard from '@/components/cards/sidebar/DashboardSidebarCard.vue';
import SidebarHeader from '@/components/headers/SidebarHeader.vue';

const drawer = useDrawer();
const route = useRoute();

const username = computed(() => route.params.username?.toString());

const { baseUrl } = drawer.props.value.payload as { baseUrl: string };
const { data: userProfile } = useUserProfile(username);
const { activeProfileTab, tabs } = useProfileTabs(userProfile);

watch(
    () => route.fullPath,
    () => drawer.close('programmatic'),
);
</script>

<template>
    <BaseDrawer>
        <SidebarHeader :text="'Profile Details'" />
        <div class="full-height-sidebar flex h-full flex-1 flex-col gap-2">
            <DashboardSidebarCard
                v-for="(tab, index) in tabs"
                :key="index"
                :to="`${baseUrl}/details/${tab.name}`"
                :disabled="tab.disabled"
                :is-active="activeProfileTab?.name === tab.name"
            >
                <template #header>
                    <h3 class="w-full flex-1 truncate" :title="tab.title ?? tab.name">{{ tab.title ?? tab.name }}</h3>
                    <component v-if="tab.icon" :is="tab.icon" class="ml-auto size-5" />
                </template>
                <template #body>
                    <h4 v-if="tab.description" title="Description" class="w-full flex-1 truncate text-wrap sm:text-nowrap">
                        {{ tab.description }}
                    </h4>
                    <h4 v-if="tab.info" title="Information" class="w-fit truncate text-nowrap sm:text-right">
                        {{ tab.info.value }}
                    </h4>
                </template>
            </DashboardSidebarCard>
        </div>
    </BaseDrawer>
</template>
