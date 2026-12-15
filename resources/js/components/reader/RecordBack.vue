<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";

/**
 * Back at the start of a record's header, to the list it came from while that list is hidden.
 */

// ----------[ Composables ]----------

const navigation = useRecordNavigation();
</script>

<template>
    <template v-if="navigation.back">
        <IconButton icon="back" :label="navigation.back.label" :href="navigation.back.href" data-reader-back />
    </template>
</template>
