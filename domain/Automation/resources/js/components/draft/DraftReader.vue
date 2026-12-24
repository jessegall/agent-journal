<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import Reader from "@components/reader/Reader.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useDraftChanges } from "../../composables/useDraftChanges";
import DraftFieldsForm from "./DraftFieldsForm.vue";

/**
 * A draft of an automation: its fields, saved as they change, what is left, and the way to try it and to turn it on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
}>();

defineOptions({ inheritAttrs: false });

// ----------[ Composables ]----------

const changes = useDraftChanges(() => props.draft);
const { status, isUnsaved } = changes;

// ----------[ Computed ]----------

const isLeft = computed(() => props.draft.left.length > 0);
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader :title="draft.name" :meta="translate('automation.frontend.draft.label')" title-on-page="seen">
                <SaveMark :status="status" />
                <template v-if="draft.canChange">
                    <span v-if="isLeft" class="px-1 text-small whitespace-nowrap text-tone-warn" data-draft-left>
                        {{ draft.leftLabel }}
                    </span>
                    <PageActionButton :action="draft.run" :pending="isUnsaved" size="touch" />
                    <PageActionButton :action="draft.turnOn" :pending="isUnsaved" is-primary size="touch" />
                    <Menu :label="translate('automation.frontend.draft.actions')">
                        <PageActionMenuItem :action="draft.delete" />
                    </Menu>
                </template>
            </RecordHeader>
        </template>
        <article class="mx-auto w-full max-w-3xl px-3 py-5 @xl:px-8" data-automation-draft>
            <h1 class="mx-4 my-0 wrap-anywhere text-title font-semibold">{{ draft.name }}</h1>
            <p class="mx-4 mt-2 mb-4 text-small text-text-3">{{ draft.chat }}</p>
            <template v-if="draft.canChange"><DraftFieldsForm :draft="draft" :changes="changes" /></template>
        </article>
    </Reader>
</template>
