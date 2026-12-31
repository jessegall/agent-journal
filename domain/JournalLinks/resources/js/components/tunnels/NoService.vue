<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import type { PageActionData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * Says that no service can give the journal an address, with a button to turn each of them on.
 */

// ----------[ Setup ]----------

defineProps<{
    offers: PageActionData[];
}>();
</script>

<template>
    <SettingsEmpty :title="translate('journal-links.frontend.tunnels.none_on')" data-no-service>
        <template v-for="offer in offers" :key="offer.label">
            <PageActionButton :action="offer" data-turn-on-service />
        </template>
    </SettingsEmpty>
</template>
