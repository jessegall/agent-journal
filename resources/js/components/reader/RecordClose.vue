<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";
import { translate } from "@shared/translate";

/**
 * Close at the end of a record's header, after a line that sets it apart from the actions: it goes back to the list.
 */

// ----------[ Setup ]----------

defineProps<{
    isAlone?: boolean;
}>();

// ----------[ Composables ]----------

const navigation = useRecordNavigation();
</script>

<template>
    <template v-if="navigation.close">
        <span class="flex flex-none items-center gap-2" data-record-close>
            <template v-if="!isAlone">
                <span class="h-4.5 w-px bg-line" aria-hidden="true" />
            </template>
            <IconButton
                icon="close"
                :label="translate('core.frontend.reader.record_close.close')"
                :href="navigation.close.href"
            />
        </span>
    </template>
</template>
