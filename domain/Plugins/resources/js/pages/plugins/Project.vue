<script setup lang="ts">
import { computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import SplitButton from "@components/button/SplitButton.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import Toggle from "@components/form/Toggle.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import TwoColumns from "@components/layout/TwoColumns.vue";
import type { RunReach, CheckRuns, PluginProjectPage, RunSchedule } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAccess from "../../components/PluginAccess.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginFolders from "../../components/PluginFolders.vue";
import PluginLastChecks from "../../components/PluginLastChecks.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginProjectRelease from "../../components/PluginProjectRelease.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import PluginReviewConsent from "../../components/PluginReviewConsent.vue";
import PluginSection from "../../components/PluginSection.vue";
import PluginSettings from "../../components/PluginSettings.vue";
import PluginTop from "../../components/PluginTop.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";
import { usePluginSend } from "../../composables/pluginSend";
import { provideProjectSaves } from "../../composables/projectSaves";

/**
 * A plugin for one project: whether it is on, when its checks run and on which folders, its settings, whether an agent may
 * review its checks, its last checks and its release. Every change saves in place.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginProjectPage>();

const RUNS: readonly { value: CheckRuns; label: string }[] = [
    { value: "manual", label: translate("plugins.frontend.project.by_hand") },
    { value: "after_edits", label: translate("plugins.frontend.project.after_edits") },
];

const RUN_SCHEDULES: readonly { value: RunSchedule; label: string }[] = [
    { value: "never", label: translate("plugins.frontend.project.never") },
    { value: "weekly", label: translate("plugins.frontend.project.weekly") },
    { value: "daily", label: translate("plugins.frontend.project.daily") },
];

// ----------[ State ]----------

const start = useForm<{
    reach: RunReach;
}>({
    reach: "changes",
});

// ----------[ Composables ]----------

const send = usePluginSend();
const flashed = usePluginRefusal();
const { status, refusal, save } = provideProjectSaves(() => props.choice.settings);

// ----------[ Computed ]----------

const isLocked = computed(() => props.choice.settings.href === null);
const shownRefusal = computed(() => refusal.value ?? flashed.value);

// ----------[ Methods ]----------

function flip(): void {
    if (props.choice.switchHref) send(props.choice.switchHref);
}

function startRun(reach: RunReach): void {
    if (!props.choice.startHref) return;

    start.reach = reach;
    start.post(props.choice.startHref);
}
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title">
                <SaveMark :status="status" />
                <template v-if="choice.updateHref">
                    <Link :href="choice.updateHref" class="text-small text-tone-warn underline" data-plugin-update-needed>
                        {{ translate("plugins.frontend.project.needs_update") }}
                    </Link>
                </template>
                <template v-if="choice.startHref">
                    <SplitButton
                        :label="choice.checkLabel"
                        :menu-label="translate('plugins.frontend.project.more_checks')"
                        :disabled="start.processing"
                        is-call-to-action
                        data-plugin-start
                        @create="startRun('changes')"
                    >
                        <MenuItem data-plugin-start-whole @click="startRun('project')">
                            {{ translate("plugins.frontend.project.check_whole") }}
                        </MenuItem>
                    </SplitButton>
                </template>
            </PluginBar>
        </template>
        <PluginTop :title="choice.name" :meta="[choice.project, choice.release.version]">
            <label class="flex items-center gap-2 text-small text-text-2">
                <span aria-hidden="true">
                    {{ translate(choice.isOn ? "plugins.frontend.project.on" : "plugins.frontend.project.off") }}
                </span>
                <Toggle
                    :label="translate('plugins.frontend.project.on_for', { project: choice.project })"
                    :model-value="choice.isOn"
                    :disabled="!choice.switchHref"
                    data-plugin-switch
                    @update:model-value="flip"
                />
            </label>
        </PluginTop>
        <PluginRefusal :refusal="shownRefusal" />
        <TwoColumns has-line>
            <template #main>
                <PluginSection :title="translate('plugins.frontend.project.when')">
                    <SegmentedControl
                        class="mt-1 self-start"
                        :label="translate('plugins.frontend.project.when')"
                        :items="RUNS"
                        :model-value="choice.settings.checkRuns"
                        :disabled="isLocked"
                        @update:model-value="save({ checkRuns: $event })"
                    />
                </PluginSection>
                <PluginSection :title="translate('plugins.frontend.project.whole')">
                    <SegmentedControl
                        class="mt-1 self-start"
                        :label="translate('plugins.frontend.project.whole')"
                        :items="RUN_SCHEDULES"
                        :model-value="choice.settings.wholeRuns"
                        :disabled="isLocked"
                        @update:model-value="save({ wholeRuns: $event })"
                    />
                </PluginSection>
                <PluginFolders :folders="choice.folders" :disabled="isLocked" />
                <PluginSettings :fields="choice.settings.fields" :disabled="isLocked" />
                <template v-if="choice.review"><PluginReviewConsent :review="choice.review" /></template>
            </template>
            <template #side>
                <template v-if="choice.access"><PluginLastChecks :runs="choice.runs" /></template>
                <PluginProjectRelease :release="choice.release" :is-on="choice.isOn" />
                <template v-if="choice.access"><PluginAccess :access="choice.access" /></template>
            </template>
        </TwoColumns>
    </PluginPage>
</template>
