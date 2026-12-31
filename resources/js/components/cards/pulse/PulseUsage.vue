<script setup lang="ts">
import type { PulseResponse } from '@/types/pulseTypes';

import { format_number, periodForHumans, validPeriods } from '@/service/pulseUtil';
import { InputSelect } from '@/components/cedar-ui/select';
import { computed } from 'vue';

import IconCursorArrowRays from '@/components/icons/IconCursorArrowRays.vue';
import IconArrowTrendingUp from '@/components/icons/IconArrowTrendingUp.vue';
import PulseSelectLabel from '@/components/pulse/PulseSelectLabel.vue';
import PulseNoResults from '@/components/pulse/PulseNoResults.vue';
import PulseUserCard from '@/components/pulse/PulseUserCard.vue';
import DashboardCard from '@/components/cards/layout/DashboardCard.vue';
import PulseScroll from '@/components/pulse/PulseScroll.vue';

import IconClock from '@/components/icons/IconClock.vue';
import IconScale from '@/components/icons/IconScale.vue';

const requestOptions = [
    { value: 'requests', title: 'making requests', key: 'userRequestsConfig' },
    { value: 'slow_requests', title: 'experiencing slow endpoints', key: 'slowRequestsCounts' },
    { value: 'jobs', title: 'dispatching jobs', key: 'jobsCounts' },
];

const props = withDefaults(
    defineProps<{
        cols?: number | string;
        rows?: number;
        pulseData?: PulseResponse;
        isLoading?: boolean;
        period: string;
    }>(),
    {
        cols: 2,
        rows: 4,
    },
);

const usage = defineModel<'requests' | 'slow_requests' | 'jobs'>('usage', { required: true });

const userRequestCounts = computed(() => props.pulseData?.usage.userRequestCounts ?? []);

const sampleRate = () => {
    switch (usage.value) {
        case 'requests':
            return props.pulseData?.usage.userRequestsConfig.sample_rate ?? 1;
        case 'slow_requests':
            return props.pulseData?.usage.slowRequestsConfig.sample_rate ?? 1;
        default:
            return props.pulseData?.usage.jobsConfig.sample_rate ?? 1;
    }
};
</script>
<template>
    <DashboardCard
        :cols="cols"
        :rows="rows"
        :name="'Usage'"
        :title="`Time: ${format_number(pulseData?.queues?.time ?? 0)}ms; Run at: ${pulseData?.servers?.runAt ? new Date(pulseData?.servers?.runAt).toLocaleDateString() : ''};`"
        :details="`past ${validPeriods.includes(period) ? periodForHumans(period) : periodForHumans(validPeriods[0])}`"
        header-class="2xl:mb-0"
    >
        <template #icon>
            <IconArrowTrendingUp v-if="usage === 'requests'" />
            <IconClock v-else-if="usage === 'slow_requests'" />
            <IconScale v-else-if="usage === 'jobs'" />
            <IconCursorArrowRays v-else />
        </template>
        <template #actions>
            <div class="flex w-full items-center text-sm">
                <PulseSelectLabel class="truncate" control-id="Select-Usage"> <span class="truncate">Top 10 users</span> </PulseSelectLabel>
                <InputSelect
                    id="Select-Usage"
                    class="flex-1 rounded-l-none capitalize ring-inset"
                    title="Select usage type"
                    :placeholder="'None'"
                    :options="requestOptions"
                    :defaultItem="0"
                    @selectItem="(option) => (usage = option.value)"
                />
            </div>
        </template>

        <PulseScroll :expand="true" :loading="isLoading">
            <PulseNoResults :isLoading="isLoading" v-if="userRequestCounts?.length === 0" />
            <div v-else class="6xl:grid-cols-2 grid grid-cols-1 gap-2 overflow-visible @lg:grid-cols-2 @3xl:grid-cols-3">
                <PulseUserCard v-for="userRequestCount in userRequestCounts" :key="userRequestCount.key" :user="userRequestCount.user">
                    <template #stats>
                        <span v-if="sampleRate() < 1" :title="`Sample rate: ${sampleRate()}, Raw value: ${format_number(userRequestCount.count)}`"
                            >~{{ format_number(userRequestCount.count * (1 / sampleRate())) }}</span
                        >
                        <template v-else>
                            {{ format_number(userRequestCount.count) }}
                        </template>
                    </template>
                </PulseUserCard>
            </div>
        </PulseScroll>
    </DashboardCard>
</template>
