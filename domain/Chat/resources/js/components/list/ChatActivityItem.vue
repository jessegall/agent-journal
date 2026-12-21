<script setup lang="ts">
import DisclosureItem from "@components/list/DisclosureItem.vue";
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import JsonTree from "@components/display/JsonTree.vue";
import type { ChatActivityData, ChatLayoutData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { useShownPaths } from "@shared/shownPath";

/**
 * One use of a tool, opening to its whole input and output.
 */

// ----------[ Setup ]----------

defineProps<{
    isOpenByDefault?: boolean;
    line: ChatActivityData;
    labels: Pick<ChatLayoutData, "inputLabel" | "outputLabel" | "noOutputText">;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <DisclosureItem variant="single" :is-open-by-default="isOpenByDefault">
        <template #lead><Icon :name="line.icon" :size="14" /></template>
        <template #title>
            <span class="flex min-w-0 items-baseline gap-2">
                <span class="shrink-0">{{ line.label }}</span>
                <template v-if="line.refusal">
                    <Chip variant="danger" data-chat-activity-refused>
                        {{ translate("chat.frontend.list.activity_item.refused") }}
                    </Chip>
                </template>
                <template v-if="line.line">
                    <span class="min-w-0 truncate font-mono text-[11px] text-text-3" data-chat-activity-detail>
                        {{ shown(line.line) }}
                    </span>
                </template>
            </span>
        </template>
        <template #detail>
            <div class="flex flex-col gap-2.5 px-3 pt-2 pb-3">
                <template v-if="line.refusal">
                    <p class="text-small text-danger" data-chat-activity-refusal>{{ line.refusal }}</p>
                </template>
                <template v-if="line.input">
                    <JsonTree :heading="labels.inputLabel" :text="line.input" />
                </template>
                <template v-if="line.output">
                    <JsonTree :heading="labels.outputLabel" :text="line.output" />
                </template>
                <template v-else-if="line.input">
                    <p class="text-small text-text-3" data-chat-activity-no-output>{{ labels.noOutputText }}</p>
                </template>
            </div>
        </template>
    </DisclosureItem>
</template>
