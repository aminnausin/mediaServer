import type { ProfileUpdateRequest } from '@/types/requests';
import type { ProfileResource } from '@/contracts/users';

import { API } from '@/service/api';

export function updateProfile(data: ProfileUpdateRequest, userId?: number) {
    const userQuery = userId != null ? `/${userId}` : '';
    return API.patch<ProfileResource>(`/profiles${userQuery}`, data, {
        headers: { 'X-Skip-Toast': 'true' },
    });
}

export function updateProfileImages(data: FormData, userId?: number) {
    const userQuery = userId != null ? `/${userId}` : '';
    data.append('_method', 'patch');
    return API.post<ProfileResource>(`/profiles/images${userQuery}`, data, {
        headers: { 'Content-Type': 'multipart/form-data', 'X-Skip-Toast': 'true' },
    });
}
