<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SettingsItem from "@components/settings/SettingsItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * The row that uninstalls an extension: a press anywhere on it opens the dialog, with the counts read again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name: string;
    line: string;
    action: PageActionData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function press(): void {
    router.reload({ only: ["detail"] });
    choose(props.action);
}
</script>

<template>
    <SettingsItem
        :title="name"
        :line="line"
        is-button
        :disabled-reason="action.disabledReason"
        data-extension-uninstall
        @press="press"
    />
</template>
