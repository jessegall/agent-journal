<script setup lang="ts">
import { computed } from "vue";
import Input from "@components/form/Input.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import type { AutomationDraftData, ChatAutomationChoicesData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { useDraftChanges } from "../../composables/useDraftChanges";
import LineChoice from "../fields/LineChoice.vue";

/**
 * The name of a draft and the chat it stands in, each changed where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
    choices: ChatAutomationChoicesData;
    changes: ReturnType<typeof useDraftChanges>;
}>();

const TRIGGER_ICONS: Record<string, IconName> = { time: "clock", said: "speech", check: "term" };

// ----------[ Composables ]----------

const { fields, type, moveTo } = props.changes;

// ----------[ Computed ]----------

const icon = computed<IconName>(() => {
    const { type: trigger, key } = fields.value.trigger ?? {};
    const event = props.choices.events.find(({ value }) => value === key);

    return TRIGGER_ICONS[trigger ?? ""] ?? event?.icon ?? "bolt";
});

const name = computed({
    get: () => fields.value.title ?? "",
    set: (words: string) => type({ title: words.trim() === "" ? null : words }),
});

const chats = computed(() => [
    { value: props.draft.place, label: props.draft.chat },
    ...props.choices.destinations.map(({ place: value, label }) => ({ value, label })),
]);

const chat = computed({
    get: () => props.draft.place,
    set: moveTo,
});
</script>

<template>
    <header class="mb-4 flex items-start gap-3">
        <IconTile :icon="icon" class="size-10" />
        <div class="min-w-0 flex-1">
            <h1 class="m-0 text-reader leading-6 font-semibold text-text">
                <template v-if="draft.canChange">
                    <Input
                        v-model="name"
                        :aria-label="translate('automation.frontend.chat.name')"
                        :placeholder="translate('automation.frontend.chat.name')"
                        bare
                        :maxlength="choices.limits.title"
                        class="w-full text-[length:inherit]! pointer-coarse:min-h-11"
                        data-automation-name
                    />
                </template>
                <template v-else>{{ draft.name }}</template>
            </h1>
            <div class="flex items-center gap-1.5 text-field text-text-3">
                <template v-if="draft.chatMark">
                    <DriverIcon :mark="draft.chatMark" :size="14" />
                </template>
                <template v-else>
                    <Icon name="speech" :size="13" />
                </template>
                <template v-if="draft.canChange">
                    <LineChoice
                        v-model="chat"
                        :options="chats"
                        :label="translate('automation.frontend.draft.chat')"
                        is-bare
                        class="-my-1 -ml-2 pointer-coarse:my-0"
                        data-draft-chat
                    />
                </template>
                <template v-else>{{ draft.chat }}</template>
                <span>{{ translate("automation.frontend.draft.label") }}</span>
            </div>
        </div>
    </header>
</template>
