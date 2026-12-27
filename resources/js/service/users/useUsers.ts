import type { MaybeRefOrGetter } from 'vue';
import type { ProfileResource, UserActivityResource } from '@/types/resources';

import { getProfileActivity, getProfileById, getProfileByName } from '@/service/users/api';
import { computed, toValue } from 'vue';
import { useQuery } from '@tanstack/vue-query';

export function useUserProfile(username: MaybeRefOrGetter<string>) {
    return useQuery<ProfileResource>({
        queryKey: computed(() => ['profileByName', toValue(username)]),
        queryFn: async () => {
            const { data } = await getProfileByName(toValue(username));
            if (!data) {
                throw new Error('Profile not found');
            }
            return data;
        },
        staleTime: 60 * 1000,
        retry: false,
    });
}

export function useUserProfileById(id: MaybeRefOrGetter<number>) {
    return useQuery<ProfileResource>({
        queryKey: computed(() => ['ProfileById', () => toValue(id)]),
        queryFn: async () => {
            const { data } = await getProfileById(toValue(id));
            if (!data) {
                throw new Error('Profile not found');
            }
            return data;
        },
        enabled: computed(() => !!toValue(id)),
        staleTime: 60 * 1000,
        retry: false,
    });
}

export function useUserActivity(username: MaybeRefOrGetter<string>) {
    return useQuery<UserActivityResource>({
        queryKey: computed(() => ['profileActivity', toValue(username)]),
        queryFn: async () => {
            const { data } = await getProfileActivity(toValue(username));

            if (!data) {
                throw new Error('Profile not found');
            }

            return data;
        },
        retry: false,
    });
}
