<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Input from "@components/form/Input.vue";
import { createTagLimits } from "@generated/types/tags";
import type { JoinChoiceData, TagDialogData } from "@generated/types/tags";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { keyOf } from "../../tagNames";
import JoinButtons from "./JoinButtons.vue";
import JoinFacts from "./JoinFacts.vue";

/**
 * Gives a tag another name. When another tag has that name already, the way on is to join the two.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: TagDialogData;
}>();

const FORM_ID = `rename-${useId()}`;
const MESSAGE_ID = `rename-message-${useId()}`;

// ----------[ State ]----------

const into = ref<JoinChoiceData>();

const form = useForm({
    name: "",
});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const key = computed(() => keyOf(form.name));
const namesake = computed(() => props.content?.choices.find((choice) => choice.key === key.value));
const refusal = computed(() => Object.values(form.errors)[0]);

const note = computed(() =>
    namesake.value ? translate("tags.frontend.rename.taken", { name: namesake.value.name }) : refusal.value,
);

const sendLabel = computed(() =>
    namesake.value ? translate("tags.frontend.rename.join") : translate("tags.frontend.rename.rename"),
);

const title = computed(() =>
    into.value
        ? translate("tags.frontend.join.confirm", { name: props.content?.name, into: into.value.name })
        : props.content?.title,
);

// ----------[ Watchers ]----------

watch(() => props.content?.name, fillName, { immediate: true });

// ----------[ Methods ]----------

function fillName(name: string | undefined): void {
    form.name = name ?? "";
}

function send(): void {
    if (!props.content || key.value === "") return;

    if (namesake.value) {
        into.value = namesake.value;

        return;
    }

    form.post(props.content.renameHref, { onSuccess: close });
}
</script>

<template>
    <OpenedDialog size="sm" body-height="short" :title="title">
        <template v-if="content && into">
            <JoinFacts :tag="content" :into="into" />
        </template>
        <template v-else-if="content">
            <form :id="FORM_ID" class="flex flex-col gap-2 px-4 py-3.5" data-rename-tag @submit.prevent="send">
                <label class="text-field text-text-2" :for="`${FORM_ID}-name`">
                    {{ translate("tags.frontend.rename.name") }}
                </label>
                <Input
                    :id="`${FORM_ID}-name`"
                    v-model="form.name"
                    :maxlength="createTagLimits.name"
                    :invalid="note !== undefined || undefined"
                    :aria-describedby="MESSAGE_ID"
                    data-tag-name
                />
                <template v-if="note">
                    <FieldNote :id="MESSAGE_ID" tone="error">{{ note }}</FieldNote>
                </template>
            </form>
        </template>
        <template #actions>
            <template v-if="into">
                <JoinButtons :into="into" @back="into = undefined" />
            </template>
            <template v-else>
                <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
                <PrimaryButton
                    type="submit"
                    :form="FORM_ID"
                    :disabled="key === ''"
                    :pending="form.processing"
                    data-rename-send
                >
                    {{ sendLabel }}
                </PrimaryButton>
            </template>
        </template>
    </OpenedDialog>
</template>
