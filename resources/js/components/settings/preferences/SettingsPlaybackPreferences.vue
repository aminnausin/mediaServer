<script setup lang="ts">
import { useAppStore } from '@/stores/AppStore';
import { storeToRefs } from 'pinia';

import SettingsToggleRow from '@/components/settings/SettingsToggleRow.vue';
import SettingsHeader from '@/components/settings/SettingsHeader.vue';
import SettingsCard from '@/components/cards/layout/SettingsCard.vue';

const { continueVideoPlayback, continueAudioPlayback } = storeToRefs(useAppStore());
</script>

<template>
    <SettingsCard>
        <template #content>
            <SettingsHeader>
                <h3 class="text-base font-medium">Resume Playback</h3>
            </SettingsHeader>
            <div class="flex w-full flex-col gap-4 sm:max-w-xs">
                <SettingsToggleRow id="settings-resume-video" label="Auto resume video" v-model="continueVideoPlayback" />
                <SettingsToggleRow id="settings-resume-audio" label="Auto resume music" v-model="continueAudioPlayback" />
            </div>
        </template>
    </SettingsCard>
</template>
