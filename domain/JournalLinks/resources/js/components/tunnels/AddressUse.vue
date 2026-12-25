<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { AddressUseData } from "@generated/types/journallinks";

import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * Something that uses the public address, with whether it works now and when it ends for want of it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    use: AddressUseData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const state = computed(() => {
    if (props.use.endsAt === null) return props.use.state;

    const ends = translate("journal-links.frontend.tunnels.ends", { date: dayName(props.use.endsAt, now.value) });

    return `${props.use.state} · ${ends}`;
});
</script>

<template>
    <div class="flex min-h-13 items-center gap-4 border-b border-line py-2 text-body" data-address-use>
        <div class="min-w-0 flex-1">
            <b class="block font-medium text-text">{{ use.name }}</b>
            <small class="block text-field text-text-3">{{ use.line }}</small>
        </div>
        <StateBadge :label="state" :tone="use.tone" is-quiet />
    </div>
</template>
