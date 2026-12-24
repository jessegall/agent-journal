<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useDraftChanges } from "../../composables/useDraftChanges";
import DraftBar from "../draft/DraftBar.vue";
import DraftFieldsForm from "../draft/DraftFieldsForm.vue";
import DraftHeading from "../draft/DraftHeading.vue";
import DraftMenu from "../draft/DraftMenu.vue";
import WithChoices from "../page/WithChoices.vue";

/**
 * A draft in the panel of its chat, in the place of the list, with the way back above it and Turn on below it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
}>();

const emit = defineEmits<{
    back: [];
}>();

// ----------[ Composables ]----------

const changes = useDraftChanges(() => props.draft);
</script>

<template>
    <section class="flex min-h-full flex-col" data-panel-draft>
        <header class="sticky top-0 z-10 flex min-h-11 items-center gap-1 border-b border-line bg-bg px-2">
            <IconButton :label="translate('automation.frontend.chat.back')" icon="chevron-back" @click="emit('back')" />
            <h2 class="m-0 truncate text-body font-medium text-text">
                {{ translate("automation.frontend.chat.new_title") }}
            </h2>
            <DraftMenu :draft="draft" />
        </header>
        <div class="flex-1 px-4 pt-5 pb-8" data-automation-draft>
            <WithChoices v-slot="{ choices }" :place="draft.place">
                <DraftHeading :draft="draft" :choices="choices" :changes="changes" />
                <template v-if="draft.canChange">
                    <DraftFieldsForm :draft="draft" :choices="choices" :changes="changes" />
                </template>
            </WithChoices>
        </div>
        <template v-if="draft.canChange">
            <footer
                class="sticky bottom-0 z-10 flex min-h-12 items-center gap-1 border-t border-line bg-bg px-2 justify-end *:first:mr-auto"
            >
                <DraftBar :draft="draft" :changes="changes" is-in-chat />
            </footer>
        </template>
    </section>
</template>
