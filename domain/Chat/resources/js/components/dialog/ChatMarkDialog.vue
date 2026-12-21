<script setup lang="ts">
import DialogTitle from "@components/dialog/DialogTitle.vue";
import { computed, type Component } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import type { DialogSize } from "@components/dialog/dialogSizes";
import Icon from "@components/icon/Icon.vue";
import ChatMarkBar from "./ChatMarkBar.vue";
import MarkFacts from "../list/MarkFacts.vue";
import { pageComponent } from "@layouts/pageComponents";
import { translate } from "@shared/translate";
import type { ChatEntryData, MarkDialogData } from "@generated/types/chat";
import type { DialogHeight } from "@generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * A chat mark opened: its line as the title, when it happened and who did it, and what it stands for as the domain
 * that wrote it reads it for the viewer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: ChatEntryData;
    content?: MarkDialogData;
}>();

const WIDTHS: Record<DialogHeight, DialogSize> = { short: "sm", middle: "md", tall: "lg" };
const CLOSE = translate("chat.frontend.dialog.mark.close");

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const height = computed(() => props.mark.dialogHeight ?? "short");
const shownComponent = computed(() => componentOf(props.content));

// ----------[ Methods ]----------

function componentOf(shown: MarkDialogData | undefined): Component | null {
    return shown?.component ? pageComponent(shown.component) : null;
}
</script>

<template>
    <OpenedDialog :title="mark.text" :size="WIDTHS[height]" :body-height="height" :close-label="CLOSE">
        <template #header>
            <div class="flex min-w-0 flex-1 items-center gap-2" data-chat-mark-dialog-header>
                <template v-if="mark.icon">
                    <Icon :name="mark.icon" :size="16" class="shrink-0" />
                </template>
                <DialogTitle>{{ mark.text }}</DialogTitle>
                <template v-if="mark.details.length > 0">
                    <span class="min-w-0 truncate text-small text-text-3">{{ shown(mark.details[0].value) }}</span>
                </template>
            </div>
        </template>
        <template v-if="content">
            <div class="flex h-full flex-col" data-chat-mark-dialog>
                <ChatMarkBar :mark="mark" :content="content" />
                <div class="min-h-0 flex-1 overflow-y-auto">
                    <template v-if="shownComponent">
                        <component :is="shownComponent" :content="content.content" />
                    </template>
                    <template v-else><MarkFacts :content="content" /></template>
                </div>
            </div>
        </template>
        <template #secondary>
            <template v-if="content?.action"><PageActionButton :action="content.action" /></template>
        </template>
    </OpenedDialog>
</template>
