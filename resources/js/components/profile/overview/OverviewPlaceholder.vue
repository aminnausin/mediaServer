<script setup lang="ts">
import ResourceTab from '@/components/resources/ResourceTab.vue';
</script>

<template>
    <ResourceTab class="flex-1">
        <div class="text-foreground-1 flex flex-1 flex-col gap-1">
            <p class="whitespace-pre">
                {{
                    `Recently Watched:
[Video]  [Video]  [Video]

Recently Listended:
[Song]  [Song]  [Song]

Favorites:
[Video]  [Folder]  [Song]

Connections:
[Anilist]`
                }}
            </p>
            <div class="mt-auto space-y-2 text-xs">
                <p>Stats: 12 items watched | 9 hours total</p>
                <p>This page is a work in progress if it wasn't obvious</p>
            </div>
        </div>
    </ResourceTab>
</template>
