<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { SaveStatus } from "@shared/savedChange";
import { translate } from "@shared/translate";

/**
 * Saving with a spinner while a change saves, and Saved with a tick for a moment once it is done.
 */

// ----------[ Setup ]----------

defineProps<{
    status: SaveStatus;
}>();
</script>

<template>
    <span class="flex items-center gap-1.5 text-small text-text-3" role="status" data-save-mark>
        <SwitchCase :value="status">
            <template #saving>
                <Spinner size="sm" />
                {{ translate("core.frontend.feedback.save_mark.saving") }}
            </template>
            <template #saved>
                <Icon name="tick" :size="13" bold class="text-tone-good" />
                {{ translate("core.frontend.feedback.save_mark.saved") }}
            </template>
        </SwitchCase>
    </span>
</template>
