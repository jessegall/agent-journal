<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import ToolButton from "@components/button/ToolButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { ChatToolbarData } from "@generated/types/chat";

/**
 * The bar under the chat tabs for the open chat: at its left a button per panel that opens it beside the chat and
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
        class="@container flex h-7 flex-none items-center gap-2 border-b border-line px-2 pointer-coarse:h-[34px]"
        data-chat-toolbar
    >
        <div class="flex min-w-0 items-center gap-0.5 overflow-x-auto" data-chat-toolbar-panels>
            <template v-for="panel in toolbar.panels" :key="panel.key">
                <IconButton
                    :icon="panel.icon"
                    :label="panel.label"
                    size="sm"
                    :pressed="isOpen(panel.key)"
                    :href="addressOf(panel.key, panel.href)"
                    tooltip
                    :data-chat-toolbar-panel="panel.key"
                />
            </template>
        </div>
        <div class="ml-auto flex flex-none items-center justify-end gap-0.5">
            <template v-if="toolbar.location">
                <ToolButton
                    icon="folder"
                    :label="toolbar.location.label"
                    :href="toolbar.location.href"
                    data-chat-toolbar-place
                />
            </template>
            <template v-if="toolbar.contextMenu">
                <ItemMenuButton
                    :mark="toolbar.contextMenu.mark"
                    :subject="toolbar.menuSubject"
                    data-chat-toolbar-menu
                />
            </template>
        </div>
    </div>
</template>
