import type { ProfileResource } from '@/contracts/users';
import type { Ref } from 'vue';

import { createTabStore } from '@/stores/TabStore';
import { storeToRefs } from 'pinia';

import LucideLayoutDashboard from '~icons/lucide/layout-dashboard';
import ProiconsGraph from '~icons/proicons/graph';
import ProiconsPhoto from '~icons/proicons/photo';

export function useProfileTabs(stateProfile: Ref<ProfileResource | undefined>) {
    const tabsStore = createTabStore(`profile-info`, () => [
        { name: 'overview', icon: LucideLayoutDashboard, description: `${stateProfile.value?.name}`, title: 'profile' },
        {
            name: 'activity',
            icon: ProiconsPhoto,
        },
        { name: 'friends', icon: ProiconsGraph },
        {
            name: 'images',
            icon: ProiconsPhoto,
        },
    ])();

    const { activeTab: activeProfileTab, tabs } = storeToRefs(tabsStore);

    return { tabs, activeProfileTab, setTab: tabsStore.setTab };
}
