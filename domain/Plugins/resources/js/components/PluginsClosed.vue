<script setup lang="ts">
import IconTile from "@components/icon/IconTile.vue";
import { translate } from "@shared/translate";

/**
 * The list of plugins for someone who does not own the journal: who does.
 */

// ----------[ Setup ]----------

defineProps<{
    ownerName: string | null;
}>();
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center gap-3 p-6 text-center" data-plugins-closed>
        <IconTile icon="lock" />
        <p class="m-0 font-semibold text-text">{{ translate("plugins.frontend.index.owners_only") }}</p>
        <p class="m-0 text-field text-text-3">
            {{ translate("plugins.frontend.index.owner", { name: ownerName ?? "" }) }}
        </p>
    </div>
</template>
