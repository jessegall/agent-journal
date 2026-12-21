<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";
import { translate } from "@shared/translate";

/**
 * Close at the end of a record's header, where the list stands beside it, or at the end of a panel: it goes back
 * to the list, or to the page, alone.
 */

// ----------[ Composables ]----------

const navigation = useRecordNavigation();
</script>

<template>
    <template v-if="navigation.close">
        <span :class="{ '@max-2xl/page:hidden': !navigation.isInPanel }">
            <CloseButton
                :label="translate('core.frontend.reader.record_close.close')"
                :href="navigation.close.href"
                :preserve-scroll="navigation.isInPanel"
                :preserve-state="navigation.isInPanel"
                data-record-close
            />
        </span>
    </template>
</template>
