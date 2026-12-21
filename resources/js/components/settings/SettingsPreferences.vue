<script setup lang="ts">
import type { BreadCrumbItem } from '@/types/types';

import { BreadCrumbs } from '@/components/cedar-ui/breadcrumbs';
import { computed } from 'vue';

import SettingsPlaybackPreferences from '@/components/settings/preferences/SettingsPlaybackPreferences.vue';
import SettingsPlayerPreferences from '@/components/settings/preferences/SettingsPlayerPreferences.vue';

import ProiconsSettings from '~icons/proicons/settings';

const breadCrumbs = computed(() => {
    const items: BreadCrumbItem[] = [
        {
            name: 'Settings',
            url: '/settings/preferences',
            icon: ProiconsSettings,
        },
    ];

    return items;
});
</script>

<template>
    <section class="flex flex-wrap items-center justify-between gap-2">
        <BreadCrumbs :bread-crumbs="breadCrumbs" />
    </section>
    <SettingsPlayerPreferences />
    <SettingsPlaybackPreferences />
</template>
