import type { ProfileUpdateRequest } from '@/types/requests';
import type { ProfileResource } from '@/contracts/users';

import { API } from '@/service/api';

export function updateProfile(data: ProfileUpdateRequest, userId?: number) {
    return API.patch<ProfileResource>(`/profiles${userId != null ? `/${userId}` : ''}`, data, {
        headers: { 'X-Skip-Toast': 'true' },
    });
}

export function updateProfileImages(data: FormData, userId?: number) {
    data.append('_method', 'patch');
    return API.post<ProfileResource>(`/profiles/images${userId != null ? `/${userId}` : ''}`, data, {
        headers: { 'Content-Type': 'multipart/form-data', 'X-Skip-Toast': 'true' },
    });
}
