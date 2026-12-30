<script setup lang="ts">
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import { hasFloatingChat } from "@domain/chat/exports/floatingChat";
import type { AutomationDraftPage } from "@generated/types/automation";
import { translate } from "@shared/translate";
import DraftBar from "../../components/draft/DraftBar.vue";
import DraftFieldsForm from "../../components/draft/DraftFieldsForm.vue";
import DraftHeading from "../../components/draft/DraftHeading.vue";
import DraftMenu from "../../components/draft/DraftMenu.vue";
import AutomationRuns from "../../components/page/AutomationRuns.vue";
import WithChoices from "../../components/page/WithChoices.vue";
import { useDraftChanges } from "../../composables/useDraftChanges";

/**
 * The page of a draft of an automation: every value changed where it stands, with what is left and Turn on in its bar.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<AutomationDraftPage, "draft" | "draftRuns" | "breadcrumbs">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const changes = useDraftChanges(() => props.draft);
</script>

<template>
    <div class="@container flex h-full min-h-0 flex-1 flex-col" data-automation-draft-page>
        <PageBar class="gap-1 pr-2 pl-4 text-body">
            <PagesButton />
            <Breadcrumbs :steps="breadcrumbs" :title="translate('automation.frontend.chat.new_title')">
                <span class="block truncate text-body font-medium">
                    {{ translate("automation.frontend.chat.new_title") }}
                </span>
            </Breadcrumbs>
            <DraftMenu :draft="draft" />
            <span class="flex-1" />
            <DraftBar :draft="draft" :changes="changes" />
        </PageBar>
        <div class="min-h-0 flex-1 overflow-y-auto" :class="{ '@min-[1080px]:pr-100': hasFloatingChat }" scroll-region>
            <article
                class="mx-auto w-full max-w-160 px-0 pt-7.5 pb-12 @max-2xl:px-4 @max-2xl:pt-4"
                data-automation-draft
            >
                <WithChoices v-slot="{ choices }" :key="draft.place" :place="draft.place">
                    <DraftHeading :draft="draft" :choices="choices" :changes="changes" />
                    <template v-if="draft.canChange">
                        <DraftFieldsForm :draft="draft" :choices="choices" :changes="changes" />
                    </template>
                </WithChoices>
                <template v-if="draftRuns.length > 0">
                    <AutomationRuns :key="draft.id" :runs="draftRuns" class="mt-6" />
                </template>
            </article>
        </div>
    </div>
</template>
