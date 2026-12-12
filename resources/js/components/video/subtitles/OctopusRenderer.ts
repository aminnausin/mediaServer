import type { SubtitleResource } from '@/contracts/media';

import type SubtitlesOctopusInstance from '@jellyfin/libass-wasm';

import { debounce } from 'lodash-es';
import { toast } from '@aminnausin/cedar-ui';

export default function useOctopusRenderer() {
    const baseFonts = ['/fonts/rubik/rubik-v31-regular.woff2', '/fonts/klee-one/klee-one-v13-regular.woff2']; // Latin, Arabic, Cyrillic

    let assInstance: SubtitlesOctopusInstance | null = null;
    let abortController: AbortController | null = null;
    let blobUrl: string | null = null;

    const loadSubs = async (url: string, signal: AbortSignal) => {
        try {
            const res = await fetch(url, { signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return await res.blob();
        } catch (e) {
            if (signal.aborted) return null; // cancelled on purpose (such as when switching to another video)
            throw e;
        }
    };

    const instantiateOctopus = async (
        nextTrack: SubtitleResource,
        getCurrentTime: () => number,
        frameRate?: number,
        fonts: string[] = [],
        extendedDescription?: string,
        showToast = false,
    ) => {
        clearOctopus();

        const video = document.getElementById('video-source') as HTMLVideoElement;
        if (!video) return;

        const controller = new AbortController();
        abortController = controller;
        const { signal } = controller;

        const languageTag = nextTrack.track_id === 0 ? `.${nextTrack.language}` : '';
        const subUrl = `/data/subtitles/${nextTrack.metadata_uuid}/${nextTrack.track_id}${languageTag}.ass`;
        const trackTitle = nextTrack.title ? `Title: ${nextTrack.title}` : `Track: ${nextTrack.track_id}`;

        try {
            const [subBlob, { default: SubtitlesOctopus }] = await Promise.all([
                showToast
                    ? toast.promise(loadSubs(subUrl, signal), {
                          loading: `Loading track ${nextTrack.track_id}...`,
                          loadingDescription: 'Initial load may take a few seconds',
                          success: 'Loaded subtitles',
                          successDescription: [trackTitle, extendedDescription].filter(Boolean).join('\n\n'),
                          error: 'Failed to load subtitles',
                          errorDescription: trackTitle,
                      })
                    : loadSubs(subUrl, signal),
                import('@jellyfin/libass-wasm'),
            ]);

            if (signal.aborted || subBlob == null) return;

            blobUrl = URL.createObjectURL(subBlob);

            // This await continues even if this instance of octopus renderer is cancelled like if im loading subs for a video and go to another video, this is never cancelled

            assInstance = new SubtitlesOctopus({
                video,
                subUrl: blobUrl,
                fonts: [...baseFonts, ...generateLanguageFonts(nextTrack.language), ...fonts],
                workerUrl: '/build/lib/subtitles-octopus/subtitles-octopus-worker.js',
                fallbackFont: '/fonts/noto-sans/NotoSans-V42-Regular.woff2',
                onError(e?: any) {
                    toast.error('Subtitles Failed', { description: e?.message ?? undefined });
                    clearOctopus();
                },
                targetFps: frameRate || 24,
                renderAhead: 90,
            });

            assInstance.setCurrentTime(getCurrentTime());
        } catch (e) {
            if (e instanceof DOMException && e.name === 'AbortError') return;
            console.error(e);
        }
    };

    const clearOctopus = () => {
        // Supposedly the jellyfin version disposes itself on error?
        abortController?.abort();
        abortController = null;
        assInstance?.dispose();
        assInstance = null;
        if (blobUrl) URL.revokeObjectURL(blobUrl);
        blobUrl = null;
    };

    const resetOctopusCache = async () => {
        assInstance?.resetRenderAheadCache();
    };

    const resizeOctopus = () => {
        assInstance?.resetRenderAheadCache();
        assInstance?.resize();
    };

    const debouncedResetOctopusCache = debounce(resetOctopusCache, 300);

    /**
     * Generates a list of language specific fonts based on a predetermined list of files
     *
     * Supports Thai, Japanese, Chinese
     *
     * @param language Language code
     * @returns string[] Language specific fonts
     */
    const generateLanguageFonts = (language?: string): string[] => {
        switch (language?.toLowerCase()) {
            case 'tha':
                return ['/fonts/noto-sans/NotoSansThai-V29-Regular.woff2'];
            case 'jpn':
                return ['/fonts/klee-one/klee-one-v13-regular.woff2'];
            case 'cn':
            case 'chi':
            case 'tc':
            case 'sc':
                return ['/fonts/noto-sans/NotoSansSC-V40-Regular.woff2', '/fonts/noto-sans/NotoSansTC-V39-Regular.woff2'];
            default:
                return [];
        }
    };

    return {
        debouncedResetOctopusCache,
        instantiateOctopus,
        clearOctopus,
        resizeOctopus,
    };
}
