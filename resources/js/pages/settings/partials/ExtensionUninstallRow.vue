<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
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
    <BaseButton
        class="flex min-h-15 w-full items-center gap-3 border-b border-line text-left hover:bg-hover"
        :disabled="Boolean(action.disabledReason)"
        :title="action.disabledReason ?? undefined"
        data-extension-uninstall
        @click="press"
    >
        <span class="min-w-0 flex-1">
            <b class="block text-body font-medium text-text">{{ name }}</b>
            <span class="block text-field text-text-3">{{ line }}</span>
        </span>
        <Icon name="chevron" :size="14" class="flex-none text-text-3" />
    </BaseButton>
</template>
