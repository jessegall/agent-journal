<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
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
    <SettingsItem :title="use.name" :line="use.line" data-address-use>
        <StateBadge :label="state" :tone="use.tone" is-quiet />
    </SettingsItem>
</template>
