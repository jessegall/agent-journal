<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import HeaderBar from "@components/layout/HeaderBar.vue";
import { useSidePanel } from "@components/shell/sidePanelContext";

/**
 * The head of every panel shown beside the page or in the side panels: Back, the panel's header bar, the content's
 * own actions, an icon button that moves it to the other place, and Close.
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
    <HeaderBar :title="title" :subline="subline">
        <template #icon="{ size }">
            <Icon :name="icon" :size="size" />
        </template>
        <template #start>
            <template v-if="panel?.backLabel">
                <IconButton icon="back" :label="`Back to ${panel.backLabel}`" @click="panel.back()" />
            </template>
        </template>
        <template #end>
            <slot name="actions" />
            <template v-if="panel?.move">
                <IconButton
                    :icon="panel.move.icon"
                    :label="panel.move.label"
                    :data-panel-move="panel.move.label"
                    @click="panel.move.run()"
                />
            </template>
            <IconButton icon="close" :label="`Close ${title}`" @click="close" />
        </template>
    </HeaderBar>
</template>
