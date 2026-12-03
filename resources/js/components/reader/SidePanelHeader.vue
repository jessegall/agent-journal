<script setup lang="ts">
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import { useSidePanel } from "@components/shell/sidePanelContext";

/**
 * The head of a side panel's content: Back to the panel under it, an icon, the title and a line under it, the content's
 * own actions, and Close. Shown beside the chat instead of in a panel, it has no Back and Close is the owner's.
 */
defineProps<{ icon: IconName; title: string; subline?: string }>();
const emit = defineEmits<{ close: [] }>();

const panel = useSidePanel();

function close(): void {
    if (panel) panel.close();
    else emit("close");
}
</script>

<template>
    <header class="flex items-center gap-2 border-b border-border px-3 py-2.5">
        <template v-if="panel?.backLabel">
            <IconButton icon="back" size="sm" :label="`Back to ${panel.backLabel}`" @click="panel.back()" />
        </template>
        <Icon :name="icon" size="sm" />
        <div class="min-w-0 flex-1" tabindex="-1">
            <b class="block truncate font-medium">{{ title }}</b>
            <template v-if="subline">
                <small class="block truncate text-small text-text-3">{{ subline }}</small>
            </template>
        </div>
        <slot name="actions" />
        <template v-if="panel?.move">
            <Button size="small" :data-panel-move="panel.move.label" @click="panel.move.run()">{{ panel.move.label }}</Button>
        </template>
        <IconButton icon="close" size="sm" :label="`Close ${title}`" @click="close" />
    </header>
</template>
