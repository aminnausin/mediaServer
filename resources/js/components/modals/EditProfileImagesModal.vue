<script setup lang="ts">
import type { ProfileImageEditorProps } from '@/types/modals';
import type { ProfileResource } from '@/types/resources';

import { updateProfileImages } from '@/service/profile/profileAPI';
import { handleEditProfile, updateUserProfile } from '@/service/profile/profileActions';
import { useQueryClient } from '@tanstack/vue-query';
import { useModalStore } from '@/stores/ModalStore';
import { BaseModal } from '@/components/cedar-ui/modal';
import { toPlural } from '@/service/util';
import { useAuth } from '@/composables/auth/useAuth';

import EditItemHeader from '@/components/headers/EditItemHeader.vue';
import EditImages from '@/components/forms/EditImages.vue';

const { isAdmin } = useAuth();

const modal = useModalStore();
const modalProps = modal.getProps<ProfileImageEditorProps>();
const queryClient = useQueryClient();

const handleProfileUpdate = (data: ProfileResource) => {
    modal.close();
    updateUserProfile(data);
    invalidateQueries();
};

const invalidateQueries = () => {
    try {
        if (!modalProps.queryKeys) return;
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
        <template #title>{{ modalProps.title ?? 'Edit Profile Images' }}</template>
        <template #description>
            <p>{{ modalProps.resource.name }} · {{ modalProps.images.length }} image{{ toPlural(modalProps.images.length) }}</p>
            <EditItemHeader
                v-if="modalProps.resource?.edited_at && modalProps.resource.editor_id"
                :edited_at="modalProps.resource.edited_at"
                :editor_id="modalProps.resource.editor_id"
            />
        </template>
        <EditImages
            :filters="['avatar', 'banner']"
            :images="modalProps.images"
            :primary-ids="{ avatar: modalProps.resource.primary_avatar_id, banner: modalProps.resource.primary_banner_id }"
            :submit-fn="(formData) => updateProfileImages(formData, isAdmin ? modalProps.resource.id : undefined)"
            :open-editor-fn="
                () => {
                    handleEditProfile(modalProps.resource);
                }
            "
            :editor-name="'Profile'"
            @handleFinish="handleProfileUpdate"
        />
    </BaseModal>
</template>
