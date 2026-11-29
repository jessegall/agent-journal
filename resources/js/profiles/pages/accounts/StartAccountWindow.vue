<script setup lang="ts">
import { useAppContext } from '@library/appContext';
import type { StartAccountData } from '@generated/types/accounts';
import PageHeader from '@library/PageHeader';
import StateBadge from '@library/StateBadge';
import { accountStateLook } from '../../accountLooks';

const { driverLabel } = useAppContext();

/**
 * The account one start ran with, for the owner: its name as it is now, also after the account was removed, its
 * status, and when the start started and ended.
 */
defineProps<{ data: StartAccountData }>();
</script>

<template>
    <div class="flex flex-col">
        <PageHeader title="Account of a start" />
        <dl class="flex flex-col gap-2 px-4 py-3 text-small">
            <div class="flex gap-2">
                <dt class="text-text-3">Account</dt>
                <dd class="flex items-center gap-2 text-text">
                    {{ data.accountLabel }}
                    <StateBadge
                        :label="accountStateLook[data.accountStatus].label"
                        :tone="accountStateLook[data.accountStatus].tone"
                    />
                </dd>
            </div>
            <div class="flex gap-2">
                <dt class="text-text-3">Driver</dt>
                <dd class="text-text">{{ driverLabel(data.driver) }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="text-text-3">Started</dt>
                <dd class="text-text tabular-nums">{{ data.startedAt }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="text-text-3">Ended</dt>
                <dd class="text-text tabular-nums">
                    {{ data.endedAt ?? 'Still running' }}
                </dd>
            </div>
        </dl>
    </div>
</template>
