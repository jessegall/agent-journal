<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { span } from "@shared/format";
import { translate } from "@shared/translate";
import type { SolvedAlertData } from "@/generated/types/core";

/**
 * The line above every page that says an alert on the journal's health is over, with how long it lasted.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    solved: SolvedAlertData;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Computed ]----------

const line = computed(() => `${props.solved.title} · ${span(props.solved.startedAt, props.solved.endedAt)}`);
</script>

<template>
    <div
        role="status"
        class="flex h-8 flex-none items-center gap-2.5 border-b border-line bg-raised px-4 text-small shadow-[inset_0_2px_0_var(--tone-good)]"
        data-health-solved
    >
        <Icon name="tick" size="md" class="flex-none text-tone-good" />
        <span class="flex-none font-semibold text-text">{{ translate("core.frontend.shell.health.solved") }}</span>
        <span class="min-w-0 flex-1 truncate text-text-3 tabular-nums">{{ line }}</span>
        <CloseButton size="xs" :label="translate('core.frontend.words.close')" @click="emit('close')" />
    </div>
</template>
