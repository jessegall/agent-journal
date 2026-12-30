<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Toggle from "@components/form/Toggle.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import Reader from "@components/reader/Reader.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import type {
    AutomationHistoryData,
    ChatAutomationHomeData,
    ChatAutomationReaderData,
} from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import { useAutomationChange } from "../../composables/useAutomationChange";
import ActionDetails from "../page/ActionDetails.vue";
import AutomationCheck from "../page/AutomationCheck.vue";
import AutomationFacts from "../page/AutomationFacts.vue";
import AutomationMenu from "../page/AutomationMenu.vue";
import AutomationRuns from "../page/AutomationRuns.vue";
import AutomationText from "../page/AutomationText.vue";
import WrittenValue from "../page/WrittenValue.vue";

/**
 * The page of one automation beside the list: its values, changed where they stand, what it says, and its runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automationReader: ChatAutomationReaderData;
    automationHome: ChatAutomationHomeData;
    automationHistory: AutomationHistoryData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { choose } = useHostedActions();
const { change, errors, isSaving } = useAutomationChange(() => props.automationReader.automation);

// ----------[ Computed ]----------

const automation = computed(() => props.automationReader.automation);
const canChange = computed(() => props.automationReader.canChange && !automation.value.restricted);
const run = computed(() => automation.value.check?.run ?? props.automationHistory.runNow);

// ----------[ Methods ]----------

function flip(): void {
    if (automation.value.switch !== null) choose(automation.value.switch);
}
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader
                :title="automation.title"
                :meta="automationHome.readerLabel"
                icon="bolt"
                title-on-page="seen"
            >
                <template #menu>
                    <AutomationMenu :automation-reader="automationReader" :automation-home="automationHome" />
                </template>
                <template v-if="run && !automation.restricted">
                    <PageActionButton :action="run" size="touch" data-run-now />
                </template>
                <template v-if="canChange && !automation.hasReview && automation.switch">
                    <Toggle
                        :model-value="automation.isOn"
                        :label="automation.switch.label"
                        is-large
                        class="mx-2 pointer-coarse:py-3"
                        data-automation-switch
                        @update:model-value="flip"
                    />
                </template>
            </RecordHeader>
        </template>
        <article class="px-6 pt-5 pb-8 @max-2xl:px-4 @max-2xl:pt-4" data-automation-reader>
            <h1 class="m-0 wrap-anywhere text-reader font-semibold text-text">
                <template v-if="canChange">
                    <WrittenValue
                        :key="automation.id"
                        :value="automation.title"
                        :label="translate('automation.frontend.chat.name')"
                        :maxlength="automationHome.limits.title"
                        is-required
                        class="-mx-1.5 w-[calc(100%+12px)] rounded-control px-1.5 hover:bg-hover focus:bg-hover"
                        data-automation-name
                        @change="change({ title: $event })"
                        @keydown.enter.prevent="($event.currentTarget as HTMLElement).blur()"
                    />
                </template>
                <template v-else>{{ automation.title }}</template>
            </h1>
            <p class="m-0 mt-1 flex items-center gap-1.5 text-field text-text-3">
                <template v-if="automationHome.chatMark">
                    <DriverIcon :mark="automationHome.chatMark" :size="12" />
                </template>
                <template v-else>
                    <Icon name="speech" :size="13" />
                </template>
                <Link :href="automationHome.openChat.href ?? ''" class="text-text-3 hover:text-text">
                    {{ automationHome.chat }}
                </Link>
                <span>·</span>
                {{ automationHome.maker }}
            </p>
            <template v-if="automation.approve || automation.decline">
                <div class="mt-3.5 flex gap-2">
                    <template v-if="automation.approve">
                        <PageActionButton
                            :action="automation.approve"
                            is-primary
                            size="touch"
                            data-automation-approve
                        />
                    </template>
                    <template v-if="automation.decline">
                        <PageActionButton :action="automation.decline" size="touch" data-automation-decline />
                    </template>
                </div>
            </template>
            <template v-if="!automation.restricted">
                <AutomationFacts
                    :key="automation.id"
                    :automation="automation"
                    :place="automationHome.place"
                    :can-change="canChange"
                    :errors="errors"
                    :is-saving="isSaving"
                    @change="change"
                />
                <template v-if="automation.trigger.command">
                    <AutomationCheck :key="automation.id" :automation="automation" />
                </template>
                <template v-if="automation.text">
                    <AutomationText
                        :automation="automation"
                        :shown-text="automationReader.shownText"
                        :can-change="canChange"
                        @change="change"
                    />
                </template>
                <template v-if="Object.keys(automation.actionDetails).length > 0">
                    <ActionDetails :automation="automation" />
                </template>
                <template v-if="errors.form || errors.title">
                    <p class="m-0 mt-3 text-small text-danger-text" role="alert">
                        {{ errors.form ?? errors.title }}
                    </p>
                </template>
                <AutomationRuns :key="automation.id" :runs="automationHistory.runs" />
            </template>
        </article>
    </Reader>
</template>
