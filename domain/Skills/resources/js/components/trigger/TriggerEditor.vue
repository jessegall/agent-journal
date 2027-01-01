<script setup lang="ts">
import { computed, ref, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import type { TriggerFormData, TriggerPluralData } from "@generated/types/core";
import TriggerField from "@components/triggers/TriggerField.vue";
import { draftOf, exampleOf, rowOfDraft, type TriggerDraft } from "@components/triggers/triggerDraft";

/**
 * One trigger while it is filled in, standing where its row stood.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    form: TriggerFormData;
    row: Record<string, unknown>;
    plurals?: TriggerPluralData[];
    errors: Record<string, string>;
    isNew?: boolean;
    isChangedElsewhere?: boolean;
    isSaving?: boolean;
}>();

const emit = defineEmits<{
    save: [row: Record<string, unknown>];
    cancel: [];
    remove: [];
    reload: [];
    change: [];
}>();

// ----------[ State ]----------

const draft = ref<TriggerDraft>(draftOf(props.form, props.row));

// ----------[ Computed ]----------

const example = computed(() => exampleOf(props.form, draft.value));

const isFilled = computed(() =>
    props.form.inputs.every((input) => !input.isRequired || draft.value[input.name].length > 0),
);

// ----------[ Watchers ]----------

watch(
    () => props.form.key,
    () => (draft.value = draftOf(props.form, props.row)),
);

// ----------[ Methods ]----------

function fill(name: string, value: string | string[]): void {
    draft.value[name] = value;

    for (const dependent of props.form.inputs.filter((input) => input.dependsOn === name)) {
        draft.value[dependent.name] = dependent.isList ? [] : "";
    }
}

function readPlurals(words: string[]): void {
    reloadProps({ only: ["triggerPlurals"], data: { words }, preserveUrl: true });
}

function save(): void {
    if (isFilled.value && !props.isChangedElsewhere) {
        emit("save", rowOfDraft(props.form, draft.value, props.row.onlyFor));
    }
}
</script>

<template>
    <li class="rounded-xl border border-border-2 bg-raised" data-trigger-editor @keydown.esc="emit('cancel')">
        <div class="flex items-center gap-2.25 px-2.75 py-1">
            <Icon :name="form.icon" class="flex-none text-text-3" />
            <BaseButton
                class="flex min-h-6 items-center gap-1 text-small"
                data-trigger-switch
                @click="emit('change')"
            >
                {{ form.label }}
                <Icon name="caret" :size="12" class="text-text-3" />
            </BaseButton>
        </div>
        <form class="flex flex-col gap-3 pt-1 pr-2.75 pb-3 pl-8.5" @submit.prevent="save">
            <TriggerField
                v-for="input in form.inputs"
                :key="`${form.key}-${input.name}`"
                :model-value="draft[input.name]"
                @update:model-value="fill(input.name, $event)"
                :input="input"
                :plurals="plurals"
                @plurals="readPlurals"
                :error="errors[input.name]"
                :within="input.dependsOn ? String(draft[input.dependsOn]) : undefined"
            />
            <div v-if="example" class="flex flex-col gap-1">
                <span class="text-small text-text-3">{{ translate("skills.frontend.triggers.example") }}</span>
                <div
                    class="overflow-x-hidden rounded-lg border border-border bg-bg-2 px-2.5 py-1.5 font-mono text-small text-text-2"
                >
                    {{ example }}
                </div>
            </div>
            <span v-if="errors.triggers" class="text-small text-danger">{{ errors.triggers }}</span>
        </form>
        <div class="flex items-center gap-1 border-t border-border py-2 pr-2 pl-6.25">
            <span v-if="isChangedElsewhere" class="pl-2.25 text-small text-tone-warn">
                {{ translate("skills.frontend.triggers.elsewhere") }}
            </span>
            <GhostButton v-else-if="!isNew" size="small" data-trigger-remove @click="emit('remove')">
                {{ translate("core.frontend.words.remove") }}
            </GhostButton>
            <span class="flex-1" />
            <GhostButton size="small" data-trigger-cancel @click="emit('cancel')">
                {{ translate("core.frontend.words.cancel") }}
            </GhostButton>
            <SecondaryButton v-if="isChangedElsewhere" size="small" data-trigger-reload @click="emit('reload')">
                {{ translate("skills.frontend.triggers.reload") }}
            </SecondaryButton>
            <PrimaryButton
                v-else
                size="small"
                :disabled="!isFilled"
                :pending="isSaving"
                data-trigger-save
                @click="save"
            >
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </div>
    </li>
</template>
