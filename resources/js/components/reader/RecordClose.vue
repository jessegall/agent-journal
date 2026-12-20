<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";
import { translate } from "@shared/translate";

/**
 * Close at the end of a record's header, where the list stands beside it: it goes back to the list alone.
 */

// ----------[ Composables ]----------

const navigation = useRecordNavigation();
</script>

<template>
    <template v-if="navigation.close">
        <span class="@max-2xl/page:hidden">
            <IconButton
                icon="close"
                size="lg"
                round
                :label="translate('core.frontend.reader.record_close.close')"
                :href="navigation.close.href"
                data-record-close
            />
        </span>
    </template>
</template>
