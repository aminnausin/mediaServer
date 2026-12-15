import { useContentStore } from '@/stores/ContentStore';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';

export function useTimelineSegments() {
    const { stateVideo, stateFolder } = storeToRefs(useContentStore());

    type Segment = { start: number; duration?: number; end?: number };

    const segments = computed<Segment[]>(() => {
        const result: (Segment | null)[] = [
            stateVideo.value.intro_start != null
                ? {
                      start: stateVideo.value.intro_start,
                      duration: stateVideo.value.intro_duration ?? stateFolder.value.series?.avg_intro_duration,
                  }
                : null,
            // stateVideo.value.duration
            //     ? {
            //           start: Math.min(1460, stateVideo.value.duration - 90),
            //           duration: 90,
            //       }
            //     : null,
        ];

        return result.filter((s): s is Segment => s !== null);
    });

    return { segments };
}
