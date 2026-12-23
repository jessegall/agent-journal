<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";
import type { ToolCommand } from "@domain/toolkits/composables/toolDraft";

/**
 * One command of a new tool: the name agents type, the program of the install step it runs, a way to take it out, and
 * what is wrong with its name.
 */

// ----------[ Setup ]----------

defineProps<{
    command: ToolCommand;
    error: string;
}>();

const emit = defineEmits<{
    rename: [name: string];
    remove: [];
}>();
</script>

<template>
    <div class="flex items-center gap-2" data-tool-command>
        <Input
            :model-value="command.name"
            class="flex-1 font-mono"
            :invalid="Boolean(error)"
            :aria-label="translate('toolkits.frontend.tool.command')"
            spellcheck="false"
            @update:model-value="emit('rename', $event)"
        />
        <span class="text-text-3">{{ translate("toolkits.frontend.tool.runs") }}</span>
        <span
            class="flex flex-1 items-center self-stretch rounded-field border border-border-3 bg-raised px-2.5 font-mono text-field text-text-2"
        >
            {{ command.program }}
        </span>
        <IconButton
            icon="close"
            size="sm"
            :label="translate('toolkits.frontend.tool.remove_command', { name: command.name })"
            @click="emit('remove')"
        />
    </div>
    <template v-if="error">
        <FieldNote tone="error">{{ error }}</FieldNote>
    </template>
</template>
