<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { service } from "@generated/routes/settings";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import StepBars from "@components/feedback/StepBars.vue";
import TextLink from "@components/Text/TextLink.vue";
import { useAppContext } from "@shared/appContext";
import { UPDATER_SERVICE, updateProgress } from "@/settings/services";
import TopBand from "@components/shell/TopBand.vue";

const DONE_DURATION = 10_000;
const DISMISSED_UPDATE = "journal-dismissed-update";

const { update, isUpdateInvalid, viewer } = useAppContext();
const now = ref(Date.now());
const dismissed = ref<string | null>(null);
const completed = ref<string | null>(null);

const progress = computed(() => (update.value === undefined ? undefined : updateProgress[update.value.step]));
const visible = computed(() => {
    const current = update.value;
    if (current === undefined || dismissed.value === current.commit) return false;

    return current.step !== "done" || completed.value === current.commit;
});
const headline = computed(() => {
    const current = update.value;
    if (current === undefined) return "";
    const commit = current.commit.slice(0, 7);

    if (current.step === "done") return `Updated to ${commit}`;
    if (current.step === "restarting") return "Restarting the journal";
    if (progress.value?.failedAt) return `The update to ${commit} failed while ${progress.value.failedAt}`;

    return `Updating the journal to ${commit}`;
});
const detail = computed(() => {
    const current = update.value;
    if (current === undefined) return "";
    if (current.step === "done") return current.subject;
    if (progress.value?.failedAt) {
        return `The journal keeps running ${current.installedCommit.slice(0, 7)} and tries the next commit.`;
    }

    return progress.value?.detail;
});
const elapsed = computed(() => {
    if (update.value === undefined) return "";
    const seconds = Math.max(0, Math.floor((now.value - Date.parse(update.value.startedAt)) / 1_000));

    return `${Math.floor(seconds / 60)} min ${seconds % 60} s`;
});
const updaterLog = service({ group: "engine", service: UPDATER_SERVICE }).url;

function hide(commit: string): void {
    dismissed.value = commit;
    sessionStorage.setItem(DISMISSED_UPDATE, commit);
}

let clock: ReturnType<typeof setInterval> | undefined;
onMounted(() => {
    dismissed.value = sessionStorage.getItem(DISMISSED_UPDATE);
    clock = setInterval(() => (now.value = Date.now()), 1_000);
});
onUnmounted(() => {
    clearInterval(clock);
});

watch(
    [() => update.value?.commit, () => update.value?.step],
    ([commit, step], [previousCommit, previousStep], onCleanup) => {
        completed.value = null;
        const current = update.value;
        if (current === undefined || commit === undefined || step !== "done") return;

        const justFinished = Date.now() - Date.parse(current.changedAt) < DONE_DURATION;
        const wasWorking = previousCommit === commit && previousStep !== "done";
        if (!justFinished && !wasWorking) return;

        completed.value = commit;
        const timer = setTimeout(() => (completed.value = null), DONE_DURATION);
        onCleanup(() => clearTimeout(timer));
    },
    { immediate: true },
);
</script>

<template>
    <TopBand v-if="isUpdateInvalid" edge="border-t-danger" data-update-bar="invalid">
        <template #lead>
            <Icon name="alert" :size="14" class="shrink-0 text-danger" />
            <strong class="font-semibold text-text">The updater status is invalid.</strong>
        </template>
        <template v-if="viewer.type === 'owner'" #end>
            <TextLink :href="updaterLog" class="shrink-0"> Read the updater’s log </TextLink>
        </template>
    </TopBand>
    <template v-else-if="update && progress && visible">
        <TopBand :edge="progress.edge" :data-update-bar="update.step">
            <template #lead>
                <template v-if="progress.step">
                    <Spinner class="shrink-0 text-status-working" />
                </template>
                <template v-else>
                    <Icon
                        :name="progress.failedAt ? 'alert' : 'tick'"
                        :size="14"
                        class="shrink-0"
                        :class="progress.failedAt ? 'text-danger' : 'text-tone-good'"
                    />
                </template>
            </template>
            <strong class="shrink-0 font-semibold text-text">{{ headline }}</strong>
            <span class="truncate text-text-2" :title="detail">{{ detail }}</span>
            <template #end>
                <template v-if="progress.step">
                    <StepBars class="hidden sm:flex" :count="3" :step="progress.step" />
                    <span class="hidden shrink-0 text-text-3 sm:inline">Step {{ progress.step }} of 3</span>
                    <span class="shrink-0 text-text-3 tabular-nums">{{ elapsed }}</span>
                </template>
                <template v-else>
                    <template v-if="progress.failedAt && viewer.type === 'owner'">
                        <TextLink :href="updaterLog" class="shrink-0"> Read the updater’s log </TextLink>
                    </template>
                    <IconButton icon="close" size="xs" label="Hide this notice" @click="hide(update.commit)" />
                </template>
            </template>
        </TopBand>
    </template>
</template>
