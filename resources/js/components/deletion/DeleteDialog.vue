<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { DeletionData, PageActionData } from "@/generated/types/core";
import CreationField from "@components/dialog/CreationField.vue";
import { computed, ref } from "vue";
import type { CreationValue } from "@components/dialog/creationValues";
import { translate } from "@shared/translate";

/**
 * What would be lost with a record or its files, read when the dialog opens, and the Delete that agrees to lose exactly
 * that. What stays, such as unfinished tasks, goes where the user chooses.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: DeletionData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const CANCEL = translate("core.frontend.deletion.delete_dialog.cancel");

// ----------[ State ]----------

const chosen = ref<CreationValue | undefined>();

// ----------[ Computed ]----------

const choice = computed(() => props.content?.choice);
const answer = computed({
    get: () => chosen.value ?? choice.value?.value ?? "",
    set: (value: CreationValue) => (chosen.value = value),
});
const deletion = computed(deletionOf);

// ----------[ Methods ]----------

/**
 * The Delete with what the user chose about what stays.
 */
function deletionOf(): PageActionData | undefined {
    const action = props.content?.deleteAction;

    if (!action?.href || !choice.value) return action;

    const address = new URL(action.href, window.location.origin);

    address.searchParams.set(choice.value.name, String(answer.value));

    return { ...action, href: address.toString() };
}
</script>

<template>
    <OpenedDialog :title="content?.title" :close-label="CANCEL">
        <template v-if="content">
            <div class="flex flex-col gap-4 px-4 pt-3.5 pb-4" data-deletion>
                <p class="m-0 text-body text-text-3" v-text="content.line" />
                <template v-for="section in content.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact>
                        <ReaderLines :lines="section.lines" />
                    </TitledSection>
                </template>
                <template v-if="choice">
                    <CreationField v-model="answer" :field="choice" :options="choice.options" :error="undefined" />
                </template>
            </div>
        </template>
        <template #actions>
            <template v-if="deletion">
                <PageActionButton :action="deletion" is-primary @click="emit('close')" />
            </template>
        </template>
    </OpenedDialog>
</template>
