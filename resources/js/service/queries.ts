import type { CategoryResource, FolderResource, TaskResource, UserResource } from '@/types/resources';
import type { AppManifest, TaskStatsResponse, WaitTimesResponse } from '@/types/types.ts';
import type { PulseResponse, PulseUsageType } from '@/types/pulseTypes';
import type { MaybeRefOrGetter, Ref } from 'vue';
import type { Session } from '@/types/model';

import { getSiteAnalytics, getPulse, getUsers, getTasks, getTaskStats, getActiveSessions, getManifest, getTaskWaitTimes } from '@/service/siteAPI.ts';
import { computed, toValue } from 'vue';
import { getSessions } from '@/service/authAPI';
import { useQuery } from '@tanstack/vue-query';
import { useAuth } from '@/composables/auth/useAuth';

import mediaAPI, { getCategories, getFolders } from '@/service/mediaAPI.ts';

export const useGetAllTags = () => {
    return useQuery({
        queryKey: ['allTags'],
        queryFn: () => {
            return mediaAPI.getTags();
        },
    });
};

export const useVideoPlayback = (idRef: Ref<number, number>) => {
    return useQuery({
        queryKey: ['videoPlayback', idRef],
        queryFn: async () => {
            if (Number.isNaN(idRef.value)) return [];
            const { data: response } = await mediaAPI.getPlayback(idRef.value);
            return response;
        },
    });
};

export const useGetPulse = (period: MaybeRefOrGetter<string>, usage: MaybeRefOrGetter<PulseUsageType>) => {
    return useQuery<{ data: PulseResponse }>({
        queryKey: computed(() => ['pulse', toValue(period), toValue(usage)]),
        queryFn: async () => {
            const { data: response } = await getPulse(toValue(period), toValue(usage));
            return response;
        },
        staleTime: 10000,
        retry: false,
    });
};

export const useGetSiteAnalytics = (period: MaybeRefOrGetter<string>) => {
    return useQuery({
        queryKey: computed(() => ['siteAnalytics', toValue(period)]),
        queryFn: async () => {
            const { data: response } = await getSiteAnalytics(toValue(period));
            return response;
        },
        staleTime: 10000,
        retry: false,
    });
};

export const useGetCategories = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<CategoryResource[]>({
        queryKey: ['auth-only', 'categories'],
        queryFn: async () => {
            const { data: response } = await getCategories();
            return response;
        },
        retry: false,
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetLibraryFolders = (id: Ref<number, number>) => {
    const { isAuthenticated } = useAuth();
    return useQuery<{ data: FolderResource[] }>({
        queryKey: ['auth-only', 'libraryFolders', id],
        queryFn: async () => {
            if (id.value < 1) return { data: [] };
            const { data: response } = await getFolders(id.value);
            return response;
        },
        retry: false,
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetUsers = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<{ data: UserResource[] }>({
        queryKey: ['users'],
        queryFn: async () => {
            const { data: response } = await getUsers();
            return response;
        },
        retry: false,
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetTasks = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<{ data: TaskResource[] }>({
        queryKey: ['tasks'],
        queryFn: async () => {
            const { data: response } = await getTasks();
            return response;
        },
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetTaskStats = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<{ data: TaskStatsResponse }>({
        queryKey: ['taskStats'],
        queryFn: async () => {
            const { data: response } = await getTaskStats();
            return response;
        },
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetActiveSessions = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<{ data: number }>({
        queryKey: ['activeSessions'],
        queryFn: async () => {
            const { data: response } = await getActiveSessions();
            return response;
        },
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetManifest = () => {
    return useQuery<{ data: AppManifest }>({
        queryKey: ['manifest'],
        queryFn: async () => {
            const { data: response } = await getManifest();
            return response;
        },
    });
};

/**
 *
 * @returns List of logged in sessions for the logged in user
 */
export const useGetSessions = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<Session[]>({
        queryKey: ['sessions'],
        queryFn: async () => {
            const { data: response } = await getSessions();
            return response;
        },
        enabled: computed(() => !!isAuthenticated.value),
    });
};

export const useGetTaskWaitTimes = () => {
    const { isAuthenticated } = useAuth();
    return useQuery<WaitTimesResponse>({
        queryKey: ['wait-times'],
        queryFn: async () => {
            const { data: response } = await getTaskWaitTimes();
            return response;
        },
        enabled: computed(() => !!isAuthenticated.value),
    });
};
