import type { FolderResource, ImageResource, MetadataResource, ProfileResource, SeriesRelation, SeriesResource, VideoResource } from './resources';

export interface ProfileImageEditorProps {
    resource: ProfileResource;
    images: ImageResource[];
    title?: string;
    queryKeys?: string[][];
}

export interface ProfileEditorProps {
    resource: ProfileResource;
    queryKeys: string[][];
    title?: string;
}

export interface FolderImageEditorProps {
    resource: SeriesResource;
    folderResource: FolderResource;
    images: ImageResource[];
    isMajorityAudio: boolean;
    title?: string;
    queryKeys?: string[][];
}

export interface MediaImageEditorProps {
    resource: MetadataResource;
    mediaResource: VideoResource;
    libraryId?: number;
    images: ImageResource[];
    title?: string;
}

export interface MediaMetadataEditorProps {
    mediaResource: VideoResource;
    title?: string;
}

export interface FolderMetadataEditorProps {
    cachedFolder: FolderResource;
    queryKeys: string[][];
    title?: string;
}

export interface FolderRelationEditorProps {
    title?: string;
    resource: SeriesResource;
    relations: SeriesRelation[];
    seriesId: number;
    queryKeys?: string[][];
}
