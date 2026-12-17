<script setup lang="ts">
import { computed, onBeforeUnmount, type Component } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { pageComponent } from "@layouts/pageComponents";
import { dateTime } from "@shared/format";
import { onPurge } from "@shared/protectedView";
import { translate } from "@shared/translate";
import type { ChatEntryData, MarkDialogData } from "@generated/types/chat";

/**
 * A chat mark opened: its line as the title, when it happened and who did it, and what it stands for as the domain
 * that wrote it reads it for the viewer. It reads again as the chat changes, and leaves nothing on the page once closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    mark: ChatEntryData;
    detail?: MarkDialogData | null;
    revision: number;
}>();

const emit = defineEmits<{
    close: [];
}>();

const READING = translate("chat.frontend.dialog.mark.reading");
const CLOSE = translate("chat.frontend.dialog.mark.close");
const STOP_PURGE = onPurge(close);

// ----------[ Computed ]----------

const item = computed(() => (props.detail?.id === props.mark.id ? props.detail : null));
const shownComponent = computed(() => componentOf(item.value));
const shape = computed(shapeOfItem);

// ----------[ Lifecycle ]----------

onBeforeUnmount(STOP_PURGE);

// ----------[ Methods ]----------

function close(): void {
    emit("close");
}

function componentOf(shown: MarkDialogData | null): Component | null {
    return shown?.component ? pageComponent(shown.component) : null;
}

function shapeOfItem(): "content" | "facts" {
    return shownComponent.value ? "content" : "facts";
}
</script>

<template>
    <ReadingDialog
        :title="mark.text"
        size="sm"
        only="markDialog"
        :values="{ record: mark.id }"
        :waiting-text="READING"
        :close-label="CLOSE"
        :revision="revision"
        transient
        @close="close"
    >
        <template #header="{ titleId }">
            <div class="flex min-w-0 flex-1 items-center gap-2" data-chat-mark-dialog-header>
                <template v-if="mark.icon">
                    <Icon :name="mark.icon" :size="16" class="shrink-0" />
                </template>
                <h2 :id="titleId" class="min-w-0 truncate text-body font-semibold text-text">{{ mark.text }}</h2>
                <template v-if="mark.details.length > 0">
                    <span class="min-w-0 truncate text-small text-text-3">{{ mark.details[0].value }}</span>
                </template>
            </div>
        </template>
        <div v-if="item" class="flex flex-col" data-chat-mark-dialog>
            <div class="flex items-center gap-2 bg-hover px-4 py-2 text-small text-text-3">
                <time :datetime="mark.at" data-chat-mark-time>{{ dateTime(mark.at, true) }}</time>
                <span>{{ mark.author.name }}</span>
                <span v-if="item.status" class="ml-auto flex items-center gap-1.5" role="status" data-chat-mark-status>
                    <Spinner v-if="item.isRunning" />
                    {{ item.status }}
                </span>
            </div>
            <SwitchCase :value="shape">
                <template #content>
                    <component :is="shownComponent" :content="item.content" />
                </template>
                <template #facts>
                    <FactList compact class="px-4 py-3">
                        <FactItem
                            v-for="(fact, index) in item.facts"
                            :key="index"
                            :term="fact.label"
                            data-chat-mark-detail
                        >
                            {{ fact.value }}
                        </FactItem>
                    </FactList>
                </template>
            </SwitchCase>
        </div>
        <template #actions>
            <PageActionButton v-if="item?.action" :action="item.action" />
        </template>
    </ReadingDialog>
</template>
