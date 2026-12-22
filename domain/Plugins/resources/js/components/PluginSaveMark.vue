<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import type { SaveStatus } from "../composables/projectSaves";

/**
 * Saving with a spinner while a change saves, and Saved with a tick for a moment once it is done.
 */

// ----------[ Setup ]----------

defineProps<{
    status: SaveStatus;
}>();
</script>

<template>
    <span class="flex items-center gap-1.5 text-small text-text-3" role="status" data-plugin-save>
        <SwitchCase :value="status">
            <template #saving>
                <Spinner size="sm" />
                {{ translate("plugins.frontend.plugin_save_mark.saving") }}
            </template>
            <template #saved>
                <Icon name="tick" :size="13" bold class="text-tone-good" />
                {{ translate("plugins.frontend.plugin_save_mark.saved") }}
            </template>
        </SwitchCase>
    </span>
</template>
