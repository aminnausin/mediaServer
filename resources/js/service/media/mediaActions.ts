import type { MediaImageEditorProps } from '@/types/modals';
import type { VideoResource } from '@/contracts/media';
import type { AxiosError } from 'axios';

import { resetSubtitles, runRegenerateFonts } from '@/service/media/attachments';
import { runRegenerateStoryboard } from '@/service/media/storyboard';
import { useModalStore } from '@/stores/ModalStore';
import { toast } from '@aminnausin/cedar-ui';

import EditMediaImagesModal from '@/components/modals/EditMediaImagesModal.vue';

export function handleEditMediaImages(media: VideoResource, libraryId?: number) {
    if (!media.metadata?.id) return toast.error('ID Missing');

    const modal = useModalStore();

    const metadataInfo = { titleTooltip: `UUID: ${media.metadata.uuid}` };
    modal.open<MediaImageEditorProps>(EditMediaImagesModal, {
        title: `Edit Media Images`,
        resource: media.metadata,
        mediaResource: media,
        libraryId,
        images: media.metadata.images ?? [],
        ...metadataInfo,
    });
}

export function handleResetSubtitles(id?: number) {
    if (!id) {
        toast.error('ID Missing');
        return;
    }
    toast.promise(resetSubtitles(id), {
        loading: 'Resetting Subtitles',
        loadingDescription: `Clearing subtitle cache`,
        success: 'Subtitles Reset!',
        error: 'Failed to reset subtitles',
        errorDescription: (err) => {
            const axiosErr = err as AxiosError<{ message?: string }>;
            return axiosErr.response?.data?.message ?? axiosErr.message;
        },
    });
}

export function handleResetFonts(videoId?: number, metadataId?: number) {
    if (!videoId || !metadataId) {
        toast.error('ID Missing');
        return;
    }

    void runRegenerateFonts(videoId, metadataId);
}

export function handleResetStoryboard(videoId?: number, metadataId?: number) {
    if (!videoId || !metadataId) {
        toast.error('ID Missing');
        return;
    }

    void runRegenerateStoryboard(videoId, metadataId);
}
