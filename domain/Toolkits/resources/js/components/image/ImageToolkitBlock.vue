<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import CommandChips from "@components/display/CommandChips.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ImageToolkitData } from "@generated/types/toolkits";

/**
 * One toolkit of an image as a block: its name, with its commands beside it or below it when they need the room, opening to each tool's Dockerfile lines, with a way to take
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
        <div class="flex items-start gap-3 px-3 py-2.5">
            <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                <BaseButton
                    class="flex min-h-6 max-w-full min-w-0 items-center gap-2 text-left"
                    :aria-expanded="isOpen"
                    @click="isOpen = !isOpen"
                >
                    <Icon name="toolbox" :size="16" class="flex-none text-text-3" />
                    <span class="truncate text-field text-text">{{ toolkit.name }}</span>
                    <template v-if="toolkit.isCustom">
                        <span class="flex-none text-small text-text-3">
                            {{ translate("toolkits.frontend.image_editor.custom") }}
                        </span>
                    </template>
                </BaseButton>
                <CommandChips :commands="toolkit.commands.split(/\s+/).filter(Boolean)" />
            </div>
            <IconButton
                icon="close"
                size="sm"
                :label="translate('core.frontend.words.remove')"
                data-image-remove
                @click="emit('remove', props.toolkit.key)"
            />
        </div>
        <template v-if="isOpen">
            <div class="flex flex-col gap-3 border-t border-line px-3 py-3">
                <template v-for="tool in toolkit.tools" :key="tool.name">
                    <div class="flex flex-col gap-1">
                        <span class="text-small text-text-2">{{ tool.name }}</span>
                        <pre class="overflow-x-auto rounded-control bg-bg-2 px-2 py-1.5 text-small text-text">{{
                            tool.recipe
                        }}</pre>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
