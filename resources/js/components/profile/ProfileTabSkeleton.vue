<script setup lang="ts">
import ResourceTab from '@/components/resources/ResourceTab.vue';
</script>
<template>
    <ResourceTab class="flex-1 *:animate-pulse">
        <div class="flex flex-col gap-1">
            <div class="flex flex-wrap justify-between gap-x-2 gap-y-1">
                <div class="flex flex-1 flex-col gap-2">
                    <div class="bg-foreground-1/20 h-7 w-48 rounded"></div>
                    <div class="bg-foreground-1/10 h-4 w-32 rounded"></div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <div class="bg-foreground-1/20 h-7 w-16 rounded"></div>
                    <div class="bg-foreground-1/10 h-4 w-28 rounded"></div>
                </div>
            </div>

            <div class="mt-1 flex flex-wrap gap-1">
                <div class="bg-foreground-1/10 h-5 w-16 rounded-xl"></div>
                <div class="bg-foreground-1/10 h-5 w-14 rounded-xl"></div>
                <div class="bg-foreground-1/10 h-5 w-20 rounded-xl"></div>
            </div>
        </div>

        <div class="mt-1 flex flex-col gap-1.5">
            <div class="bg-foreground-1/10 h-3 w-full rounded"></div>
            <div class="bg-foreground-1/10 h-3 w-full rounded"></div>
            <div class="bg-foreground-1/10 h-3 w-full rounded"></div>
            <div class="bg-foreground-1/10 h-3 w-3/4 rounded"></div>
        </div>

        <div class="mt-2 grid grid-cols-2 gap-2 @sm:grid-cols-4">
            <div v-for="i in 4" :key="i" class="bg-surface-3 flex flex-col items-center gap-1.5 rounded-lg p-3">
                <div class="bg-foreground-1/20 h-5 w-12 rounded"></div>
                <div class="bg-foreground-1/10 h-3 w-16 rounded"></div>
            </div>
        </div>
    </ResourceTab>
</template>
