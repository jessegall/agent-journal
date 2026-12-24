<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Toggle from "@components/form/Toggle.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import Reader from "@components/reader/Reader.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import type { AutomationHistoryData, ChatAutomationReaderData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import { useAutomationChange } from "../../composables/useAutomationChange";
import AutomationFacts from "../page/AutomationFacts.vue";
import AutomationRuns from "../page/AutomationRuns.vue";
import CheckOutcome from "../page/CheckOutcome.vue";
import PageSection from "../page/PageSection.vue";
import WrittenValue from "../page/WrittenValue.vue";
import CheckReview from "./CheckReview.vue";
import { SEND_MESSAGE } from "./sentAction";

/**
 * The page of one automation beside the list: its values, changed where they stand, what it says, and its runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automationReader: ChatAutomationReaderData;
    automationHistory: AutomationHistoryData;
}>();

defineOptions({ inheritAttrs: false });

// ----------[ Composables ]----------

const { choose } = useHostedActions();
const { change, errors, isSaving } = useAutomationChange(() => props.automationReader.automation);

// ----------[ Computed ]----------

const automation = computed(() => props.automationReader.automation);
const canChange = computed(() => props.automationReader.automations.canChange && !automation.value.restricted);
const run = computed(() => automation.value.check?.run ?? props.automationHistory.runNow);
const details = computed(() => Object.entries(automation.value.actionDetails));

const textTitle = computed(() =>
    automation.value.actionKey === SEND_MESSAGE
        ? translate("automation.frontend.chat.text")
        : translate("automation.frontend.page.text"),
);

// ----------[ Methods ]----------

function flip(): void {
    if (automation.value.switch !== null) choose(automation.value.switch);
}

function changeText(text: string): void {
    const { actionKey, actionInput } = automation.value;

    change({ action: { key: actionKey, input: { ...actionInput, text } } });
}
</script>

<template>
    <Reader>
        <template #header>
            <RecordHeader
                :title="automation.title"
                :meta="automationReader.readerLabel"
                icon="bolt"
                title-on-page="seen"
            >
                <template #menu>
                    <Menu :label="automationReader.menuLabel" align="left">
                        <PageActionMenuItem :action="automationReader.openChat" />
                        <PageActionMenuItem v-if="automationReader.automations.canChange" :action="automation.delete" />
                    </Menu>
                </template>
                <PageActionButton v-if="run && !automation.restricted" :action="run" size="touch" data-run-now />
                <Toggle
                    v-if="canChange && !automation.hasReview && automation.switch"
                    :model-value="automation.isOn"
                    :label="automation.switch.label"
                    is-large
                    class="mx-2 pointer-coarse:py-3"
                    data-automation-switch
                    @update:model-value="flip"
                />
            </RecordHeader>
        </template>
        <article class="px-6 pt-5 pb-8 @max-2xl:px-4 @max-2xl:pt-4" data-automation-reader>
            <h1 class="m-0 wrap-anywhere text-reader font-semibold text-text">
                <WrittenValue
                    v-if="canChange"
                    :key="automation.id"
                    :value="automation.title"
                    :label="translate('automation.frontend.chat.name')"
                    :maxlength="120"
                    is-required
                    class="-mx-1.5 w-[calc(100%+12px)] rounded-control px-1.5 hover:bg-hover focus:bg-hover"
                    data-automation-name
                    @change="change({ title: $event })"
                    @keydown.enter.prevent="($event.currentTarget as HTMLElement).blur()"
                />
                <template v-else>{{ automation.title }}</template>
            </h1>
            <p class="m-0 mt-1 flex items-center gap-1.5 text-field text-text-3">
                <DriverIcon v-if="automationReader.chatMark" :mark="automationReader.chatMark" :size="12" />
                <Icon v-else name="speech" :size="13" />
                <Link :href="automationReader.openChat.href ?? ''" class="text-text-3 hover:text-text">
                    {{ automationReader.chat }}
                </Link>
                <span>·</span>
                {{ automationReader.maker }}
            </p>
            <template v-if="automation.approve || automation.decline">
                <div class="mt-3.5 flex gap-2">
                    <PageActionButton
                        v-if="automation.approve"
                        :action="automation.approve"
                        is-primary
                        size="touch"
                        data-automation-approve
                    />
                    <PageActionButton
                        v-if="automation.decline"
                        :action="automation.decline"
                        size="touch"
                        data-automation-decline
                    />
                </div>
            </template>
            <template v-if="!automation.restricted">
                <AutomationFacts
                    :key="automation.id"
                    :automation="automation"
                    :place="automationReader.automations.place"
                    :can-change="canChange"
                    :errors="errors"
                    :is-saving="isSaving"
                    @change="change"
                />
                <PageSection v-if="automation.trigger.command" :title="translate('automation.frontend.page.check')">
                    <div class="grid max-w-160 gap-3 rounded-xl border border-border bg-raised px-3.5 py-3">
                        <CheckReview :key="automation.id" :trigger="automation.trigger" :interval="null" />
                        <CheckOutcome v-if="automation.check" :check="automation.check" />
                    </div>
                </PageSection>
                <PageSection v-if="automation.text" :title="textTitle">
                    <WrittenValue
                        v-if="canChange"
                        :key="automation.id"
                        :value="automation.text"
                        :label="textTitle"
                        :is-required="automation.actionKey === SEND_MESSAGE"
                        class="max-w-160 rounded-xl border border-border bg-raised px-3.5 py-3 text-body leading-6 text-text hover:border-border-3 focus:border-text-4"
                        data-automation-text
                        @change="changeText"
                    />
                    <p
                        v-else
                        class="m-0 max-w-160 rounded-xl border border-border bg-raised px-3.5 py-3 text-body leading-6 wrap-anywhere whitespace-pre-line text-text"
                    >
                        {{ automation.text }}
                    </p>
                </PageSection>
                <PageSection v-if="details.length > 0" :title="automation.actionLabel">
                    <dl
                        class="m-0 grid max-w-160 gap-2.5 rounded-xl border border-border bg-raised px-3.5 py-3 text-body"
                    >
                        <div v-for="[label, value] in details" :key="label">
                            <dt class="text-small text-text-3">{{ label }}</dt>
                            <dd class="m-0 wrap-anywhere whitespace-pre-line text-text">{{ value }}</dd>
                        </div>
                    </dl>
                </PageSection>
                <p v-if="errors.form || errors.title" class="m-0 mt-3 text-small text-danger-text" role="alert">
                    {{ errors.form ?? errors.title }}
                </p>
                <AutomationRuns :key="automation.id" :runs="automationHistory.runs" />
            </template>
        </article>
    </Reader>
</template>
