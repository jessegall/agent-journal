<script setup lang="ts">
import { computed } from "vue";
import Input from "@components/form/Input.vue";
import type { ChatAutomationChoicesData } from "@generated/types/automation";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { translate } from "@shared/translate";
import type { ActionChange } from "../../composables/draftFields";
import FieldLine from "./FieldLine.vue";
import LineChoice from "./LineChoice.vue";
import LongText from "./LongText.vue";

/**
 * What an automation does: the action, whom and what it is for on one line, and its words below them. Each value is
 * changed where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    actionKey: string;
    input: Record<string, string>;
    recipient: string;
    isWriting?: boolean;
    choices: ChatAutomationChoicesData;
}>();

const emit = defineEmits<{
    change: [action: ActionChange];
    type: [action: ActionChange];
}>();

const HERE = "";

// ----------[ Computed ]----------

const actions = computed(() => props.choices.actions.map(({ value, label, icon }) => ({ value, label, icon })));
const action = computed(() => props.choices.actions.find(({ value }) => value === props.actionKey));
const picked = computed(() => action.value?.fields.filter(({ type }) => type === "choice") ?? []);
const written = computed(() => action.value?.fields.filter(({ type }) => type !== "choice") ?? []);

const chosen = computed({
    get: () => props.actionKey,
    set: (key: string) => emit("change", { key }),
});

const destination = computed({
    get: () => props.input.to ?? HERE,
    set: (chat: string) => emit("change", { input: { to: chat || null } }),
});

const destinations = computed(() => [
    { value: HERE, label: translate("automation.frontend.chat.this_chat") },
    ...props.choices.destinations,
]);

const textLabel = computed(() =>
    action.value?.needsText === false
        ? translate("automation.frontend.chat.note")
        : translate("automation.frontend.chat.text"),
);

// ----------[ Methods ]----------

function write(name: string, words: string): void {
    emit("type", { input: { [name]: words || null } });
}
</script>

<template>
    <FieldLine>
        <LineChoice
            v-model="chosen"
            :options="actions"
            :label="translate('automation.frontend.chat.do')"
            data-field="action.key"
        />
        <template v-if="action?.sendsToChat">
            <LineChoice
                v-model="destination"
                :options="destinations"
                :joint="translate('automation.frontend.draft.joint.to')"
                :label="translate('automation.frontend.chat.to')"
                data-automation-to
            />
        </template>
        <template v-else-if="action?.namesRecipient">
            <span class="inline-flex gap-2 text-field" data-automation-recipient>
                <span class="text-text-3">{{ translate("automation.frontend.draft.joint.to") }}</span>
                {{ recipient }}
            </span>
        </template>
        <template v-for="field in picked" :key="field.name">
            <LineChoice
                :model-value="input[field.name] ?? ''"
                :options="field.options"
                :joint="action?.joints[field.name]"
                :label="field.label"
                :data-field="`action.input.${field.name}`"
                @update:model-value="emit('change', { input: { [field.name]: $event } })"
            />
        </template>
    </FieldLine>
    <template v-if="action">
        <div class="flex flex-col gap-1.5 border-t border-line px-3.5 pt-3 pb-3.25">
            <template v-if="isWriting">
                <SkeletonLines :label="translate('automation.frontend.draft.writing')" :count="2" />
            </template>
            <template v-if="written.length === 0">
                <LongText
                    :key="actionKey"
                    :model-value="input.text ?? ''"
                    :label="textLabel"
                    data-field="action.input.text"
                    @update:model-value="write('text', $event)"
                />
            </template>
            <template v-for="field in written" :key="actionKey + field.name">
                <template v-if="field.type === 'text'">
                    <label class="flex items-baseline gap-3 text-body pointer-coarse:text-empty">
                        <span class="flex-none text-text-3">{{ field.label }}</span>
                        <Input
                            :model-value="input[field.name] ?? ''"
                            bare
                            maxlength="250"
                            class="flex-1 text-body! font-medium pointer-coarse:min-h-11 pointer-coarse:text-[16px]!"
                            :data-field="`action.input.${field.name}`"
                            @update:model-value="write(field.name, $event)"
                        />
                    </label>
                </template>
                <template v-else>
                    <LongText
                        :model-value="input[field.name] ?? ''"
                        :label="field.label"
                        :data-field="`action.input.${field.name}`"
                        @update:model-value="write(field.name, $event)"
                    />
                </template>
            </template>
        </div>
    </template>
</template>
