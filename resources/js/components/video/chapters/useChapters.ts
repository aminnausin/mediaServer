import { useContentStore } from '@/stores/ContentStore';
import { storeToRefs } from 'pinia';
import { computed } from 'vue';

type Chapter = { start: number; end: number; name: string };

const USE_DEFAULT_OUTRO = false;

export function useChapters() {
    const { stateVideo, stateFolder } = storeToRefs(useContentStore());

    const chapters = computed<Chapter[]>(() => {
        const result: Chapter[] = [];

        const { intro_start, intro_duration, duration } = stateVideo.value;
        const introLength = intro_duration ?? stateFolder.value.series?.avg_intro_duration;

        if (intro_start != null && introLength) {
            result.push({ start: intro_start, end: intro_start + introLength, name: 'intro' });
        }

        if (USE_DEFAULT_OUTRO && duration) {
            const start = Math.min(1460, duration - 90);
            result.push({ start, end: start + 90, name: 'outro' });
        }

        return result;
    });

    const chapterAt = (time: number) => chapters.value.find((c) => time >= c.start && time < c.end) ?? null;

    return { chapters, chapterAt };
}
