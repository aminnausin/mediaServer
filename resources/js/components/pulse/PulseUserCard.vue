<script setup lang="ts">
defineProps<{ user: { name: string; extra?: any; avatar?: string } }>();
</script>
<template>
    <div class="data-card pulse-card flex items-center justify-between gap-2">
        <div class="flex items-center gap-3 overflow-hidden">
            <img v-if="user?.avatar" :src="user.avatar" :alt="user.name" loading="lazy" class="size-8 rounded-full object-cover" />

            <div class="overflow-hidden">
                <div class="truncate text-sm font-medium" :title="user.name">
                    {{ user.name }}
                </div>

                <div class="text-foreground-2 truncate text-xs" :title="user.name ?? user.extra">
                    {{ !user.name ? 'Deleted' : user.extra }}
                </div>
            </div>
        </div>

        <div class="text-base font-semibold tabular-nums">
            <slot name="stats"> </slot>
        </div>
    </div>
</template>
