<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import CommandChips from "@components/display/CommandChips.vue";
import { translate } from "@shared/translate";
import type { ToolkitPickData } from "@/generated/types/toolkits";

/**
 * A tool or toolkit in the toolkit: its name, New when it was made in this dialog, its commands, and Take out.
 */

// ----------[ Setup ]----------

defineProps<{
    pick: ToolkitPickData;
    isMade: boolean;
}>();

const emit = defineEmits<{
    remove: [];
}>();
</script>

<template>
    <div
        class="flex min-h-11 items-center gap-2.5 rounded-field border bg-raised py-1.5 pr-1.5 pl-3"
        :class="isMade ? 'border-tone-work' : 'border-border-2'"
        :data-held-pick="pick.pin"
    >
        <span class="min-w-0 flex-1">
            <span class="flex items-baseline gap-2">
                <span class="font-medium text-text">{{ pick.name }}</span>
                <template v-if="isMade">
                    <span class="text-small text-tone-work">{{ translate("toolkits.frontend.editor.new_mark") }}</span>
                </template>
            </span>
            <CommandChips class="mt-1" :commands="pick.commands" />
        </span>
        <IconButton
            icon="close"
            size="sm"
            :label="translate('toolkits.frontend.editor.take_out', { name: pick.name })"
            @click="emit('remove')"
        />
    </div>
</template>
