<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { DemoOpenPage } from "@generated/types/demos";
import StartSteps from "../../components/StartSteps.vue";

/**
 * The tab a demo is opened in: it wakes one that sleeps, shows it start, and sends the browser to the demo's own
 * address with a one-time code.
 */

// ----------[ Setup ]----------

const props = defineProps<DemoOpenPage>();

// ----------[ State ]----------

const exchange = useTemplateRef<HTMLFormElement>("exchange");
const ticket = ref("");
const unreachable = ref(false);
const asking = useForm({});
const waking = useForm({});

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const failed = computed(() => (unreachable.value ? "reach" : props.failedCheck));
const running = computed(() => props.launch.state === "running" || props.launch.state === "idle");
const starting = computed(() => props.launch.state === "starting");

const heading = computed(() => {
    if (failed.value) return translate("demos.frontend.open.unavailable");
    if (props.isExpired) return translate("demos.frontend.open.expired");
    if (props.launch.state === "failed") return translate("demos.frontend.open.failed");

    return translate("demos.frontend.open.stopped");
});

const detail = computed(() =>
    failed.value ? translate(`demos.frontend.open.check.${failed.value}`) : props.launch.reason,
);
const loading = computed(() => !failed.value && !props.isExpired && (running.value || starting.value));

const button = computed(() => {
    if (failed.value) return null;
    if (props.isExpired) return "again";
    if (props.launch.state === "failed") return props.canStart ? "try_again" : null;

    return props.canStart || props.launch.canWake ? "again" : null;
});

// ----------[ Watchers ]----------

watch(running, (now) => {
    if (now) enter();
});

// ----------[ Lifecycle ]----------

onMounted(async () => {
    if (props.failedCheck || props.isExpired) return;

    if (!(await reaches())) {
        unreachable.value = true;

        return;
    }

    if (running.value) enter();
    else if (props.isWakingVisit && props.launch.canWake && document.visibilityState === "visible") wake();
});

// ----------[ Methods ]----------

async function reaches(): Promise<boolean> {
    try {
        await fetch(props.probeHref, { mode: "no-cors", cache: "no-store", credentials: "omit" });

        return true;
    } catch {
        return false;
    }
}

function wake(): void {
    waking.post(props.wakeHref, { preserveState: true, preserveScroll: true });
}

function press(): void {
    if (props.isExpired && running.value) return window.location.replace(window.location.pathname);

    const href = props.launch.canWake ? props.wakeHref : props.startHref;

    waking.post(href, { preserveState: true, preserveScroll: true });
}

function enter(): void {
    if (failed.value || props.isExpired) return;

    asking.post(props.ticketHref, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: async () => {
            ticket.value = page.flash.demoTicket as string;
            await nextTick();
            exchange.value?.submit();
        },
    });
}
</script>

<template>
    <div class="relative flex min-h-screen flex-col bg-bg">
        <p class="px-4 pt-4 text-body font-semibold text-text">{{ translate("demos.frontend.open.journal") }}</p>
        <main class="flex flex-1 flex-col items-center justify-center px-6 pb-16 text-center" aria-live="polite">
            <template v-if="loading">
                <div class="relative size-14" aria-hidden="true">
                    <div
                        class="absolute inset-0 animate-spin rounded-full border-2 border-border-2 border-t-text motion-reduce:animate-none"
                    />
                    <div
                        class="absolute inset-3 flex items-center justify-center rounded-lg bg-brand font-semibold text-on-brand"
                    >
                        J
                    </div>
                </div>
                <h1 class="mt-6 text-title font-semibold text-text">
                    {{ translate("demos.frontend.open.title", { name }) }}
                </h1>
                <StartSteps :step="launch.step" />
                <p
                    class="mt-6 flex items-center gap-2 rounded-lg border border-border-2 px-3 py-3 text-body text-text-3"
                >
                    <Icon name="info" :size="14" class="shrink-0" />
                    {{ translate("demos.frontend.open.warning") }}
                </p>
            </template>
            <template v-else>
                <EmptyState :title="heading" :text="detail">
                    <template #actions>
                        <PrimaryButton v-if="button" class="mt-4" :disabled="waking.processing" @click="press">
                            {{ translate(`demos.frontend.open.${button}`) }}
                        </PrimaryButton>
                    </template>
                </EmptyState>
            </template>
        </main>
        <form ref="exchange" :action="exchangeHref" method="post" class="hidden">
            <input type="hidden" name="ticket" :value="ticket" />
        </form>
    </div>
</template>
