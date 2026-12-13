<script setup lang="ts">
import type { FolderResource } from '@/contracts/media';

import { handleEditFolderImages } from '@/service/folder/folderActions';
import { ButtonText } from '@/components/cedar-ui/button';
import { useAuth } from '@/composables/auth/useAuth';
import { FLAGS } from '@/config/featureFlags';

import TablerDownloadOff from '@/components/icons/TablerDownloadOff.vue';
import TablerDownload from '@/components/icons/TablerDownload.vue';

import ProiconsDelete from '~icons/proicons/delete';
import ProiconsPhoto from '~icons/proicons/photo';
import IconEdit from '@/components/icons/IconEdit.vue';
import IconPlay from '@/components/icons/IconPlay.vue';

const emit = defineEmits<{ clickAction: [] }>();
const props = withDefaults(
    defineProps<{
        handleClosePopover?: () => void;
        data: FolderResource;
        processing: boolean;
        libraryDownloadsEnabled: boolean;
        handleToggleDownloads: (id: number, currentValue: boolean) => Promise<void>;
    }>(),
    {},
);

const { isAdmin, isAuthenticated } = useAuth();
</script>

<template>
    <div class="space-y-4 text-xs lg:p-1 lg:text-sm" v-if="data">
        <div class="space-y-2 text-sm">
            <p class="leading-none font-medium">Manage Folder</p>
            <p class="text-foreground-1">Set Folder Properties.</p>
        </div>

        <div class="flex flex-col gap-2 dark:*:bg-neutral-900">
            <ButtonText title="Play" :to="`/${data.category_id}/${data.title}`">
                <p class="flex-1 text-start">Play</p>
                <template #icon> <IconPlay class="size-4" /></template>
            </ButtonText>
            <template v-if="isAuthenticated">
                <ButtonText
                    title="Edit Folder"
                    @click.stop.prevent="
                        () => {
                            if (handleClosePopover) handleClosePopover();
                            emit('clickAction');
                        }
                    "
                >
                    <p class="flex-1 text-start">Edit Folder</p>
                    <template #icon> <IconEdit class="size-4" /></template>
                </ButtonText>

                <ButtonText
                    title="Edit Images"
                    @click.stop.prevent="
                        () => {
                            if (handleClosePopover) handleClosePopover();
                            handleEditFolderImages(props.data);
                        }
                    "
                >
                    <p class="flex-1 text-start">Edit Images</p>
                    <template #icon> <ProiconsPhoto class="size-4" /></template>
                </ButtonText>
            </template>

            <template v-if="isAdmin">
                <ButtonText
                    v-if="libraryDownloadsEnabled && data.series"
                    :title="'Toggle Downloads'"
                    @click="handleToggleDownloads(data.series.id, data.series.downloads_enabled ?? false)"
                    :disabled="processing"
                >
                    <p class="flex-1 text-start">{{ data.series?.downloads_enabled ? 'Disable' : 'Enable' }} Downloads</p>
                    <template #icon> <TablerDownload v-if="data.series?.downloads_enabled" class="size-4" /> <TablerDownloadOff v-else class="size-4" /></template>
                </ButtonText>

                <ButtonText
                    v-if="FLAGS.USE_REMOVABLE_FOLDERS"
                    class="text-danger dark:text-foreground-0 dark:bg-danger-3! dark:hocus:bg-danger!"
                    title="Remove From Server"
                    disabled
                >
                    <p class="flex-1 text-start">Remove Folder</p>
                    <template #icon> <ProiconsDelete class="size-4" /></template>
                </ButtonText>
            </template>
        </div>
    </div>
</template>
