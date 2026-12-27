<script setup lang="ts">
import type { ProfileResource } from '@/contracts/users';
import type { ComputedRef } from 'vue';

import { inject } from 'vue';

import ResourceTab from '@/components/resources/ResourceTab.vue';

const profile = inject<ComputedRef<ProfileResource>>('data');
</script>

<script setup lang="ts"></script>
<template>
    <ResourceTab class="flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="flex-1 text-base">Who?</h3>
        </div>

        <div class="text-foreground-1 flex flex-1 flex-col gap-1">
            <p>{{ profile?.bio }}</p>
            <p class="whitespace-pre">
                {{
                    `Recently Watched:
[Video]  [Video]  [Video]

Recently Listended:
[Song]  [Song]  [Song]

Favorites:
[Video]  [Folder]  [Song]

Socials:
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
