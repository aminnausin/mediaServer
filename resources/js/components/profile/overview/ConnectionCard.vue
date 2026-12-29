<script setup lang="ts">
import type { ProfileConnectionResource } from '@/contracts/connections';

import { CONNECTION_META } from '@/contracts/connections';
import { toPossessive } from '@/service/util';
import { ButtonBase } from '@/components/cedar-ui/button';
import { cn } from '@aminnausin/cedar-ui';

withDefaults(defineProps<{ connection: ProfileConnectionResource; style?: 'default' | 'wide' }>(), { style: 'default' });
</script>
<template>
    <ButtonBase
        target="_blank"
        rel="noopener noreferrer"
        :href="connection.url"
        :style="{ '--brand': CONNECTION_META[connection.provider].color, 'transition-property': 'inherit' }"
        :title="`${toPossessive(connection.username)} ${connection.provider} profile`"
        :use-size="false"
        :class="
            cn(
                'group inline-flex items-center gap-1 rounded-md py-1 pr-3 pl-1.5',
                'text-foreground-0 text-sm shadow-sm hover:text-(--brand) dark:shadow-none',
                'ring-r-button ring hover:not-focus-visible:ring-(--brand)',
                'bg-surface-2 dark:bg-surface-3',
                'outline-2 outline-transparent focus-visible:outline-2 focus-visible:outline-(--brand)',
                { 'ring-foreground-0/10 flex w-fit gap-2 rounded-md': style === 'wide', 'dark:hover:bg-(--brand)/5': style === 'default' },
            )
        "
    >
        <span :class="cn('flex size-5 shrink-0 items-center justify-center rounded-full bg-[#19212D] p-1', { 'size-8 rounded-md p-0': style === 'wide' })">
            <component :is="CONNECTION_META[connection.provider].icon" :class="cn('size-full object-contain text-white', { 'size-5': style === 'wide' })" />
        </span>
        <span v-if="style === 'wide'" class="flex flex-col leading-tight">
            <span class="duration-input transition-colors group-hover:text-(--brand)">@{{ connection.username }}</span>
            <span class="text-foreground-1 text-xs">{{ CONNECTION_META[connection.provider].label }}</span>
        </span>
        <span v-else> @{{ connection.username }} </span>
    </ButtonBase>
</template>
