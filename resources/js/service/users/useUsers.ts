import type { MaybeRefOrGetter } from 'vue';
import type { ProfileResource, UserActivityResource } from '@/types/resources';

import { getProfileActivity, getProfileById, getProfileByName } from '@/service/users/api';
import { computed, toValue } from 'vue';
import { useQuery } from '@tanstack/vue-query';
import { toast } from '@aminnausin/cedar-ui';

import axios from 'axios';

export function useUserProfile(username: MaybeRefOrGetter<string>) {
    return useQuery<ProfileResource>({
        queryKey: computed(() => ['profileByName', toValue(username)]),
        queryFn: async () => {
            try {
                const { data } = await getProfileByName(toValue(username));
                return data;
            } catch (error) {
                if (axios.isAxiosError(error) && error.response?.status === 404) {
                    toast.error('Profile not found');
                }

                throw error;
            }
        },
        staleTime: 60 * 1000,
        retry: false,
    });
}

export function useUserProfileById(id: MaybeRefOrGetter<number>) {
    return useQuery<ProfileResource>({
        queryKey: computed(() => ['ProfileById', () => toValue(id)]),
        queryFn: async () => {
            try {
                const { data } = await getProfileById(toValue(id));
                return data;
            } catch (error) {
                if (axios.isAxiosError(error) && error.response?.status === 404) {
                    toast.error('Profile not found');
                }

                throw error;
            }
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
            try {
                const { data } = await getProfileActivity(toValue(username));
                return data;
            } catch (error) {
                if (axios.isAxiosError(error) && error.response?.status === 404) {
                    toast.error('Profile not found');
                }

                throw error;
            }
        },
        retry: false,
    });
}
