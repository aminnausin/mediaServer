import { useContentStore } from '@/stores/ContentStore';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';

type Chapter = { start: number; duration?: number; end?: number; name: string };

const USE_DEFAULT_OUTRO = false;

export function useChapters() {
    const { stateVideo, stateFolder } = storeToRefs(useContentStore());

    const chapters = computed<Chapter[]>(() => {
        const result: (Chapter | null)[] = [
            stateVideo.value.intro_start != null
                ? {
                      start: stateVideo.value.intro_start,
                      duration: stateVideo.value.intro_duration ?? stateFolder.value.series?.avg_intro_duration,
                      name: 'intro',
                  }
                : null,
            USE_DEFAULT_OUTRO && stateVideo.value.duration
                ? {
                      start: Math.min(1460, stateVideo.value.duration - 90),
                      duration: 90,
                      name: 'outro',
                  }
                : null,
        ];

        return result.filter((s): s is Chapter => s !== null);
    });

    return { chapters };
}
