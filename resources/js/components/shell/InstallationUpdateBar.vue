<script setup lang="ts">
import { router, usePoll } from "@inertiajs/vue3";
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { settings } from "@generated/routes/settings";
import Icon from "@library/Icon";
import IconButton from "@library/IconButton";
import Spinner from "@library/Spinner";
import StepBars from "@library/StepBars";
import TextLink from "@library/TextLink";
import { useAppContext } from "@library/appContext";
import { SERVICES_SECTION, UPDATER_SERVICE, updateProgress } from "@/settings/services";

const POLL_INTERVAL = 10_000;
const DONE_DURATION = 10_000;
const DISMISSED_UPDATE = "journal-dismissed-update";

const { update, viewer } = useAppContext();
const now = ref(Date.now());
const dismissed = ref<string | null>(null);
const completed = ref<string | null>(null);

const updateRead = { only: ["update"], preserveErrors: true, onHttpException: keepTrying, onNetworkError: keepTrying };
usePoll(POLL_INTERVAL, updateRead, { background: "pause" });

/**
 * A read that fails while the journal restarts is tried again by the next poll, never shown as an error page: the
 * bar keeps asking until the journal answers, then shows where the update stands.
 */
function keepTrying(): false {
    return false;
}

/** The browser came back online: the update is read at once instead of at the next poll. */
function readUpdateNow(): void {
    router.reload(updateRead);
}

const progress = computed(() => update.value === undefined ? undefined : updateProgress[update.value.step]);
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
const updaterLog = settings.url({ query: { section: SERVICES_SECTION, service: UPDATER_SERVICE } });

function hide(commit: string): void {
    dismissed.value = commit;
    sessionStorage.setItem(DISMISSED_UPDATE, commit);
}

let clock: ReturnType<typeof setInterval> | undefined;
onMounted(() => {
    dismissed.value = sessionStorage.getItem(DISMISSED_UPDATE);
    clock = setInterval(() => (now.value = Date.now()), 1_000);
    window.addEventListener("online", readUpdateNow);
});
onUnmounted(() => {
    clearInterval(clock);
    window.removeEventListener("online", readUpdateNow);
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
    <template v-if="update && progress && visible">
        <div
            class="flex h-8 shrink-0 items-center gap-2.5 border-t-2 border-b border-b-line bg-raised px-3 text-small"
            :class="progress.edge"
            :data-update-bar="update.step"
        >
            <template v-if="progress.step">
                <Spinner class="shrink-0 text-status-working" />
            </template>
            <template v-else>
                <Icon :name="progress.failedAt ? 'alert' : 'tick'" :size="14" class="shrink-0"
                    :class="progress.failedAt ? 'text-danger' : 'text-tone-good'" />
            </template>
            <div role="status" class="flex min-w-0 flex-1 items-baseline gap-2.5">
                <strong class="shrink-0 font-semibold text-text">{{ headline }}</strong>
                <span class="truncate text-text-2" :title="detail">{{ detail }}</span>
            </div>
            <template v-if="progress.step">
                <StepBars class="hidden sm:flex" :count="3" :step="progress.step" />
                <span class="hidden shrink-0 text-text-3 sm:inline">Step {{ progress.step }} of 3</span>
                <span class="shrink-0 text-text-3 tabular-nums">{{ elapsed }}</span>
            </template>
            <template v-else>
                <template v-if="progress.failedAt && viewer.type === 'owner'">
                    <TextLink :href="updaterLog" class="shrink-0">
                        Read the updater’s log
                    </TextLink>
                </template>
                <IconButton icon="close" size="xs" label="Hide this notice" @click="hide(update.commit)" />
            </template>
        </div>
    </template>
</template>
