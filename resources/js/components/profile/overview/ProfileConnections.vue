<script setup lang="ts">
import type { UserActivityResource } from '@/contracts/users';

import { ButtonBase } from '@/components/cedar-ui/button';

import ConnectionCard from '@/components/profile/overview/ConnectionCard.vue';
import ResourceTab from '@/components/resources/ResourceTab.vue';

import LucideWaypoints from '@/components/icons/LucideWaypoints.vue';
import ProiconsAdd from '~icons/proicons/add';

defineProps<{ data?: UserActivityResource; isLoading?: boolean; isOwnProfile?: boolean }>();
defineEmits<{ add: [] }>();
</script>

<template>
    <ResourceTab class="gap-3">
        <div v-if="isLoading" class="contents *:animate-pulse">
            <div class="bg-foreground-0/10 h-5 w-32 rounded"></div>
            <div class="flex flex-wrap gap-2">
                <div class="bg-foreground-0/5 h-4 w-28 rounded"></div>
                <div class="bg-foreground-0/5 h-4 w-24 rounded"></div>
            </div>
        </div>
        <template v-else-if="data?.connections?.length">
            <h3 class="text-sm font-medium">Connections</h3>
            <div class="flex flex-wrap gap-2">
                <ConnectionCard v-for="connection in data.connections" :key="connection.id" :connection="connection" />
            </div>
        </template>

        <div v-else class="border-foreground-1/20 text-foreground-1 flex flex-col items-center gap-1 p-4">
            <div class="flex w-full items-center justify-center gap-2 text-center tracking-widest text-balance">
                <LucideWaypoints class="hidden size-4 shrink-0 *:stroke-[1.4] sm:block" />
                <p>No connections {{ isOwnProfile ? 'yet' : '' }}</p>
            </div>
            <ButtonBase v-if="isOwnProfile" type="button" class="hover:text-foreground-0 gap-1" disabled style="transition-property: inherit" @click="$emit('add')">
                <ProiconsAdd class="size-4 shrink-0" /> Add connections
            </ButtonBase>
        </div>
    </ResourceTab>
</template>
