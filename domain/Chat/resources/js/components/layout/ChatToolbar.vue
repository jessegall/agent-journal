<script setup lang="ts">
import ToolButton from "@components/button/ToolButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { ChatToolbarData } from "@generated/types/chat";

/**
 * The bar under the chat tabs for the open chat: in its middle a button per panel that opens it beside the chat and
 * closes it again; at its right the project the chat's agent works in and the chat's own menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    toolbar: ChatToolbarData;
    openKey: string | null;
    closeHref?: string;
}>();

// ----------[ Methods ]----------

function isOpen(key: string): boolean {
    return props.openKey === key;
}

function addressOf(key: string, href: string): string {
    return isOpen(key) ? (props.closeHref ?? href) : href;
}
</script>

<template>
    <div
        role="toolbar"
        :aria-label="toolbar.label"
        class="@container grid h-7 flex-none grid-cols-[minmax(0,1fr)_auto_minmax(min-content,1fr)] items-center gap-2 border-b border-line px-2 pointer-coarse:h-[34px]"
        data-chat-toolbar
    >
        <span aria-hidden="true" />
        <div class="flex min-w-0 items-center gap-0.5 overflow-x-auto" data-chat-toolbar-panels>
            <template v-for="panel in toolbar.panels" :key="panel.key">
                <ToolButton
                    :icon="panel.icon"
                    :label="panel.label"
                    :pressed="isOpen(panel.key)"
                    :href="addressOf(panel.key, panel.href)"
                    :data-chat-toolbar-panel="panel.key"
                />
            </template>
        </div>
        <div class="flex min-w-0 items-center justify-end gap-0.5">
            <template v-if="toolbar.place">
                <ToolButton
                    icon="folder"
                    :label="toolbar.place.label"
                    :href="toolbar.place.href"
                    data-chat-toolbar-place
                />
            </template>
            <template v-if="toolbar.contextMenu">
                <ItemMenuButton :mark="toolbar.contextMenu" :subject="toolbar.menuSubject" data-chat-toolbar-menu />
            </template>
        </div>
    </div>
</template>
