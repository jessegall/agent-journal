<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";

/**
 * Back at the start of a record's header, to the list it came from: where the list does not stand beside it, such as on a phone.
 */

// ----------[ Composables ]----------

const navigation = useRecordNavigation();
</script>

<template>
    <template v-if="navigation.back">
        <span :class="{ '@2xl/page:hidden': navigation.close }">
            <IconButton
                icon="back"
                size="lg"
                round
                :label="navigation.back.label"
                :href="navigation.back.href"
                data-reader-back
            />
        </span>
    </template>
</template>
