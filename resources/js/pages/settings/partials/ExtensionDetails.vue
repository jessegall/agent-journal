<script setup lang="ts">
import SettingsItem from "@components/settings/SettingsItem.vue";
import { useFold } from "@/composables/useFold";
import ExtensionFact from "./ExtensionFact.vue";
import type { ExtensionFactData } from "@/generated/types/core";

/**
 * Everything a careful reader wants of a version, folded away at first; a text for agents opens in place.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    rows: ExtensionFactData[];
}>();

// ----------[ Composables ]----------

const { isOpen, contentId, toggle } = useFold();
</script>

<template>
    <section data-extension-details>
        <SettingsItem
            :title="title"
            is-button
            :is-open="isOpen"
            :aria-controls="contentId"
            data-extension-details-fold
            @press="toggle"
        />
        <dl :id="contentId" class="m-0">
            <template v-if="isOpen">
                <template v-for="row in rows" :key="row.label">
                    <ExtensionFact :fact="row" />
                </template>
            </template>
        </dl>
    </section>
</template>
