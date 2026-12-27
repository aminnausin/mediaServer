import type { ProfileResource, UserActivityResource } from '@/types/resources';

import { API } from '@/service/api';

export async function getProfileByName(username: string): Promise<{ data: ProfileResource }> {
    const parsedId = Number.parseInt(username);
    if (!Number.isNaN(parsedId) && parsedId.toString() === username) return getProfileById(parsedId);

    const { data } = await API.get(`/profiles/@${username}`, { headers: { 'X-Skip-Toast': true } });
    return data;
}

export async function getProfileById(id: number): Promise<{ data: ProfileResource }> {
    const { data } = await API.get(`/profiles/${id}`, { headers: { 'X-Skip-Toast': true } });
    return data;
}

export async function getProfileActivity(username: string): Promise<{ data: UserActivityResource }> {
    return API.get(`/profiles/@${username}/activity`, { headers: { 'X-Skip-Toast': true } });
}
