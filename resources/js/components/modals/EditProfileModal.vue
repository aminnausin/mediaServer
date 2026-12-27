<script setup lang="ts">
import type { ProfileEditorProps } from '@/types/modals';
import type { ProfileResource } from '@/types/resources';

import { updateUserProfile } from '@/service/profile/profileActions';
import { useQueryClient } from '@tanstack/vue-query';
import { useModalStore } from '@/stores/ModalStore';
import { BaseModal } from '@/components/cedar-ui/modal';

import EditItemHeader from '@/components/headers/EditItemHeader.vue';
import EditProfile from '@/components/forms/EditProfile.vue';

const modal = useModalStore();
const modalProps = modal.getProps<ProfileEditorProps>();
const queryClient = useQueryClient();

const handleProfileUpdate = (data: ProfileResource) => {
    modal.close();
    updateUserProfile(data);
    invalidateQueries();
};

const invalidateQueries = () => {
    try {
        const QueriesToInvalidate: string[][] = modalProps.queryKeys;

        QueriesToInvalidate.forEach(async (query) => {
            await queryClient.invalidateQueries({
                queryKey: query,
            });
        });
    } catch (error) {
        console.log('Failed to invalidate queries after updating your profile.', error);
    }
};
</script>

<template>
    <BaseModal>
        <template #title>{{ modalProps.title ?? 'Edit Profile' }}</template>
        <template #description v-if="modalProps.resource?.edited_at && modalProps.resource.editor_id">
            <EditItemHeader :edited_at="modalProps.resource.edited_at" :editor_id="modalProps.resource.editor_id" />
        </template>
        <EditProfile v-if="modalProps.resource" :profile="modalProps.resource" @handleFinish="handleProfileUpdate" />
    </BaseModal>
</template>
