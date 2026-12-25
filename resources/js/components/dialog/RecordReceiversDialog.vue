<script setup lang="ts">
import { computed, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReceiverChoiceItem from "@components/dialog/ReceiverChoiceItem.vue";
import Checkbox from "@components/form/Checkbox.vue";
import SearchField from "@components/form/SearchField.vue";
import type { ReceiverChoiceData, RecordReceiversData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { useSavedInTurn } from "@shared/useSavedInTurn";

/**
 * With whom a record is shared, or who it goes to: every agent, user and project under its title, found by its name or
 * its chat. A choice of several is saved at once; the one chosen is sent by the button at the end.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: RecordReceiversData;
}>();

const CANCEL = translate("core.frontend.words.cancel");

// ----------[ State ]----------

const words = ref("");
const chosen = ref<string[]>([]);
const staysShared = ref(true);

// ----------[ Composables ]----------

const { close } = useDialog();
const { isSaving, save } = useSavedInTurn();

// ----------[ Computed ]----------

const groups = computed(() => {
    const wanted = words.value.trim().toLowerCase();

    return (props.content?.groups ?? [])
        .map((group) => ({ ...group, choices: group.choices.filter((choice) => namesOf(choice).includes(wanted)) }))
        .filter((group) => group.choices.length > 0);
});

// ----------[ Watchers ]----------

watch(() => props.content, takeChosen, { immediate: true });

// ----------[ Methods ]----------

/** Takes who is chosen from what was read, but not while a newer choice is on its way. */
function takeChosen(content: RecordReceiversData | undefined): void {
    if (isSaving.value) return;

    const choices = content?.groups.flatMap((group) => group.choices) ?? [];

    chosen.value = choices.filter((choice) => choice.isChosen).map((choice) => choice.value);
}

function namesOf(choice: ReceiverChoiceData): string {
    return `${choice.label} ${choice.detail ?? ""}`.toLowerCase();
}

function choose(value: string): void {
    if (!props.content?.takesSeveral) {
        chosen.value = [value];

        return;
    }

    share(chosen.value.includes(value) ? chosen.value.filter((other) => other !== value) : [...chosen.value, value]);
}

function share(audiences: string[]): void {
    if (!props.content) return;

    chosen.value = audiences;
    save(props.content.action, { audiences });
}

function send(): void {
    if (!props.content) return;

    const isKept = props.content.keepLabel !== null && staysShared.value;

    save(props.content.action, { receiver: chosen.value[0], staysShared: isKept }, close);
}
</script>

<template>
    <OpenedDialog size="sm" :title="content?.title">
        <template v-if="content">
            <div class="flex h-full flex-col" data-record-receivers>
                <p class="m-0 truncate px-4 pt-3 text-small text-text-3" data-receivers-line>{{ content.line }}</p>
                <div class="px-3 pt-3 pb-2">
                    <SearchField v-model="words" inset :label="content.searchLabel" />
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto px-2 pb-2">
                    <template v-for="group in groups" :key="group.title">
                        <div
                            :role="content.takesSeveral ? 'group' : 'radiogroup'"
                            :aria-label="group.title"
                            data-receiver-group
                        >
                            <p class="m-0 px-2 pt-2 pb-1 text-small text-text-3" aria-hidden="true">
                                {{ group.title }}
                            </p>
                            <template v-for="choice in group.choices" :key="choice.value">
                                <ReceiverChoiceItem
                                    :choice="choice"
                                    :is-chosen="chosen.includes(choice.value)"
                                    :takes-several="content.takesSeveral"
                                    @choose="choose(choice.value)"
                                />
                            </template>
                        </div>
                    </template>
                    <template v-if="groups.length === 0">
                        <p class="m-0 px-2 py-3 text-field text-text-3" data-no-receivers>{{ content.emptyLabel }}</p>
                    </template>
                </div>
                <template v-if="content.keepLabel">
                    <label class="flex items-center gap-2.5 border-t border-line px-4 py-3 text-field" data-keep-shared>
                        <Checkbox v-model="staysShared" />
                        {{ content.keepLabel }}
                    </label>
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="content?.clearLabel">
                <GhostButton :disabled="chosen.length === 0" data-stop-sharing @click="share([])">
                    {{ content.clearLabel }}
                </GhostButton>
            </template>
            <template v-if="content?.submitLabel">
                <GhostButton @click="close">{{ CANCEL }}</GhostButton>
                <PrimaryButton :disabled="chosen.length === 0" :pending="isSaving" data-hand-over @click="send">
                    {{ content.submitLabel }}
                </PrimaryButton>
            </template>
        </template>
    </OpenedDialog>
</template>
