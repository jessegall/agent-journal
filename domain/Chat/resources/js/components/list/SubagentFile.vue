<script setup lang="ts">
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import PathText from "@components/text/PathText.vue";
import { useShownPaths } from "@shared/shownPath";
import type { SubagentFileData } from "@generated/types/chat";
import ChatFileEdit from "./ChatFileEdit.vue";

/**
 * One file a subagent changed, with the lines it added and removed, opening to each change.
 */

// ----------[ Setup ]----------

defineProps<{
    file: SubagentFileData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <li class="border-b border-line" data-subagent-file>
        <BaseButton
            class="flex min-h-10 w-full items-center gap-2.25 py-1 pr-6 pl-4 text-left text-field hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:min-h-12"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            <Icon
                name="chevron"
                :size="12"
                class="flex-none text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            />
            <PathText class="min-w-0 flex-1" :path="shown(file.path)" />
            <span class="flex-none text-small text-tone-good tabular-nums">+{{ file.added }}</span>
            <span class="flex-none text-small text-danger tabular-nums">−{{ file.removed }}</span>
        </BaseButton>
        <template v-if="isOpen">
            <ol class="border-t border-line [&>li:last-child]:border-b-0">
                <template v-for="edit in file.edits" :key="edit.key">
                    <ChatFileEdit :edit="edit" is-flush :shows-every-line="false" hides-path />
                </template>
            </ol>
        </template>
    </li>
</template>
