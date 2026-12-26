<script setup lang="ts">
import { toast } from '@aminnausin/cedar-ui';
import { ref } from 'vue';

import ResourceTab from '@/components/resources/ResourceTab.vue';

const blockedFriends = ref(0);
</script>

<script setup lang="ts"></script>
<template>
    <ResourceTab class="flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="flex-1 text-base">Who?</h3>
            <div class="flex flex-wrap gap-2">
                <ButtonText
                    text="Add Friend"
                    @click="
                        () => {
                            toast.error('Friend not added...', { description: 'You do not know why...', life: 10000 });
                            toast.success('Other Sessions Logged Out Successfully', { description: 'You do not know why...', life: 10000 });
                        }
                    "
                    class="flex-10 dark:ring-neutral-700"
                />
                <ButtonText
                    text="Block"
                    class="flex-1 dark:ring-neutral-700"
                    @click="
                        () => {
                            blockedFriends += 1;
                            toast.info('Friend Blocked', { description: `You have blocked ${blockedFriends} friend(s). How nice of you.` });
                        }
                    "
                />
            </div>
        </div>

        <div class="text-foreground-1 flex flex-1 flex-col gap-1">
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
