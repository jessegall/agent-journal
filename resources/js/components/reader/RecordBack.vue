<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";

/**
 * Back at the start of a record's header, to the list it came from: where the list does not stand beside it, such as on
 * a phone or in a panel.
 */

// ----------[ Composables ]----------

const navigation = useRecordNavigation();

// ----------[ Computed ]----------

const isHiddenWhenWide = computed(() => navigation.value.close !== undefined && !navigation.value.isInPanel);
</script>

<template>
    <template v-if="navigation.back">
        <span :class="{ '@2xl/page:hidden': isHiddenWhenWide }">
            <IconButton
                icon="chevron-back"
                size="lg"
                round
                :label="navigation.back.label"
                :href="navigation.back.href"
                :preserve-scroll="navigation.isInPanel"
                :preserve-state="navigation.isInPanel"
                data-reader-back
            />
        </span>
    </template>
</template>
