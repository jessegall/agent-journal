<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * The line under the field of a folder that says why it was refused, or that nothing matches the words.
 */

// ----------[ Setup ]----------

defineProps<{
    fault: string | null;
}>();
</script>

<template>
    <p
        class="flex min-h-7.5 items-center gap-1.75 px-2 py-1.5 text-field max-[760px]:min-h-11 max-[760px]:text-card"
        :class="fault === null ? 'text-text-3' : 'text-danger'"
        role="status"
        data-plugin-folder-note
    >
        <template v-if="fault"><Icon name="alert" :size="14" class="flex-none" /></template>
        {{ fault ?? translate("plugins.frontend.plugin_folder_entry.no_matches") }}
    </p>
</template>
