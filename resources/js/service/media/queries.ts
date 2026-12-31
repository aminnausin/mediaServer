import type { MaybeRefOrGetter } from 'vue';

import { computed, toValue } from 'vue';
import { getUserViewCount } from '@/service/mediaAPI';
import { useQuery } from '@tanstack/vue-query';

export const usePersonalViewCount = (metadataId: MaybeRefOrGetter<number | undefined>, userId: MaybeRefOrGetter<number | undefined>) =>
    useQuery({
        queryKey: ['user-view-count', computed(() => toValue(metadataId)), computed(() => toValue(userId))],
        queryFn: async ({ queryKey }) => {
            const { data } = await getUserViewCount(queryKey[1] as number);
            return Number(data);
        },
        enabled: computed(() => !!toValue(metadataId) && !!toValue(userId)),
    });
