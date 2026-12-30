import type { ProfileEditorProps, ProfileImageEditorProps } from '@/types/modals';
import type { ProfileResource } from '@/contracts/users';

import { useModalStore } from '@/stores/ModalStore';
import { useAuthStore } from '@/stores/AuthStore';
import { toPossessive } from '@/service/util';
import { storeToRefs } from 'pinia';
import { toast } from '@aminnausin/cedar-ui';

import EditProfileImagesModal from '@/components/modals/EditProfileImagesModal.vue';
import EditProfileModal from '@/components/modals/EditProfileModal.vue';

export function handleEditProfileImages(profile?: ProfileResource) {
    if (!profile?.id) return toast.error('ID Missing');

    const modal = useModalStore();

    modal.open<ProfileImageEditorProps>(EditProfileImagesModal, {
        title: `Edit ${toPossessive(profile.username ?? 'User')} Profile Images`,
        resource: profile,
        images: profile.images ?? [],
        queryKeys: [['profileByName', profile.name]],
    });
}

export function handleEditProfile(profile?: ProfileResource) {
    if (!profile?.id) return toast.error('ID Missing');

    const modal = useModalStore();

    modal.open<ProfileEditorProps>(EditProfileModal, {
        title: `Edit ${toPossessive(profile.username ?? 'User')} Profile`,
        resource: profile,
        queryKeys: [['profileByName', profile.name]],
    });
}

export function updateUserProfile(profile: ProfileResource) {
    const { userData } = storeToRefs(useAuthStore());
    if (userData.value?.id !== profile.id) return;
    userData.value.avatar = profile.avatar;
    userData.value.display_name = profile.display_name ?? profile.name;
}
