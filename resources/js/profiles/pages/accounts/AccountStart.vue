<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import { useAppContext } from "@library/appContext";
import { dateTime } from "@library/format";
import type { StateTone } from "@library/StateBadge";
import type { AccountStatus } from "@generated/types/accounts";
import type { AccountStartPage } from "@library/CoreTypes";

/**
 * The account one start ran with: its name as it is now, also after it was removed, its state, the driver, and when
 * the start started and ended. A start knows no expiry, so its state never says Expired.
 */
defineProps<{ start: NonNullable<AccountStartPage["start"]> }>();
const { driverLabel } = useAppContext();

setLayoutProps({ title: "Account of a start" });

const STATES: Record<AccountStatus, { label: string; tone: StateTone }> = {
    authenticated: { label: "Signed in", tone: "good" },
    unauthenticated: { label: "Needs sign-in", tone: "warn" },
    removing: { label: "Removing", tone: "busy" },
    removed: { label: "Removed", tone: "quiet" },
};
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Account of a start" />
        <div class="space-y-3 px-4 pb-4" data-account-start>
            <p class="text-small text-text-3">
                Started <time :datetime="start.startedAt">{{ dateTime(start.startedAt) }}</time> ·
                <template v-if="start.endedAt"
                    >Ended <time :datetime="start.endedAt">{{ dateTime(start.endedAt) }}</time></template
                >
                <template v-else>Still running</template>
            </p>
            <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2">
                <dt class="text-text-3">Account</dt>
                <dd class="flex items-center gap-2">
                    {{ start.accountLabel }}
                    <StateBadge :label="STATES[start.accountStatus].label" :tone="STATES[start.accountStatus].tone" />
                </dd>
                <dt class="text-text-3">Driver</dt>
                <dd>{{ driverLabel(start.driver) }}</dd>
            </dl>
        </div>
    </div>
</template>
