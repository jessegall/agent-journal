<script setup lang="ts">
import { ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CommandChips from "@components/display/CommandChips.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ImageToolkitData } from "@generated/types/toolkits";

/**
 * One toolkit of an image as a block: its name and commands, opening to each tool's Dockerfile lines, with a way to take
 * it out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    toolkit: ImageToolkitData;
}>();

const emit = defineEmits<{
    remove: [key: string];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
</script>

<template>
    <div class="rounded-card border border-line" :data-image-toolkit="toolkit.key">
        <div class="flex items-center gap-3 px-3 py-2.5">
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 text-left"
                :aria-expanded="isOpen"
                @click="isOpen = !isOpen"
            >
                <Icon name="toolbox" :size="16" class="flex-none text-text-3" />
                <span class="truncate text-field text-text">{{ toolkit.name }}</span>
                <span v-if="toolkit.isCustom" class="text-small text-text-3">
                    {{ translate("toolkits.frontend.image_editor.custom") }}
                </span>
            </button>
            <CommandChips :commands="toolkit.commands.split(/\s+/).filter(Boolean)" />
            <IconButton
                icon="close"
                size="sm"
                :label="translate('toolkits.frontend.image_editor.remove')"
                data-image-remove
                @click="emit('remove', props.toolkit.key)"
            />
        </div>
        <div v-if="isOpen" class="flex flex-col gap-3 border-t border-line px-3 py-3">
            <div v-for="tool in toolkit.tools" :key="tool.name" class="flex flex-col gap-1">
                <span class="text-small text-text-2">{{ tool.name }}</span>
                <pre class="overflow-x-auto rounded-control bg-bg-2 px-2 py-1.5 text-small text-text">{{ tool.recipe }}</pre>
            </div>
        </div>
    </div>
</template>
