<script setup lang="ts">
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * Content of a settings page that is no item, such as a form, a chart or a row of buttons, between the edges of the page
 * and with its line under it. A tight one has the room of an item, such as a search field above a table.
 */

// ----------[ Setup ]----------

defineProps<{
    isTight?: boolean;
}>();
</script>

<template>
    <SettingsBand data-settings-content>
        <div :class="isTight ? 'py-settings-item' : 'py-settings-content'"><slot /></div>
    </SettingsBand>
</template>
