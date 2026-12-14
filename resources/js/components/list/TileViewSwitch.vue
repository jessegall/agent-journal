<script setup lang="ts">
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";

/**
 * The switch between a gallery's grid of tiles and its plain list of names.
 */

// ----------[ Setup ]----------

const view = defineModel<"grid" | "list">({ required: true });

const VIEWS = [
    { value: "grid", label: translate("core.frontend.list.tile_view_switch.grid") },
    { value: "list", label: translate("core.frontend.list.tile_view_switch.list") },
] as const;
</script>

<template>
    <SegmentedControl
        v-model="view"
        :label="translate('core.frontend.list.tile_view_switch.view')"
        :items="VIEWS"
        data-tile-view-switch
    />
</template>
