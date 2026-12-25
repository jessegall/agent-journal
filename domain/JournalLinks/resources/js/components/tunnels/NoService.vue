<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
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
    <div class="flex min-h-18 flex-wrap items-center gap-2 border-b border-line py-2 text-body" data-no-service>
        <b class="min-w-0 flex-1 font-medium text-text">{{ translate("journal-links.frontend.tunnels.none_on") }}</b>
        <template v-for="offer in offers" :key="offer.label">
            <PageActionButton :action="offer" size="normal" data-turn-on-service />
        </template>
    </div>
</template>
