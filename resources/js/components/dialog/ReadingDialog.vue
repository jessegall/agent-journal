<script setup lang="ts">
import SettledContent from "@components/layout/SettledContent.vue";
import DialogLoading from "@components/dialog/DialogLoading.vue";
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";

/**
 * A dialog that reads the page values it shows when it opens, when its values change and when its revision moves on: a
 * wait while the first read runs, Try again when a read fails, then its content. A transient dialog keeps the address
 * as it is and leaves nothing of what it read on the page once it closes.
 */

// ----------[ Types ]----------

type ReadState = "waiting" | "failed" | "read";

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        title: string;
        size?: "sm" | "md" | "lg";
        only: string | readonly string[];
        waitingText: string;
        closeLabel?: string;
        values?: Record<string, string>;
        revision?: number;
        transient?: boolean;
    }>(),
    {
        size: "md",
        values: () => ({}),
        revision: 0,
        transient: false,
        closeLabel: undefined,
    },
);

defineSlots<{
    header?: (scope: { titleId: string }) => unknown;
    default?: (props: { isReading: boolean }) => unknown;
    summary?: () => unknown;
    actions?: () => unknown;
}>();

const emit = defineEmits<{
    close: [];
}>();

const FAILED = translate("core.frontend.dialog.reading.failed");
const TRY_AGAIN = translate("core.frontend.dialog.reading.try_again");

// ----------[ State ]----------

const state = ref<ReadState>("waiting");
const failure = ref(FAILED);
const isReading = ref(false);
let newestRead = 0;
let cancelRead: (() => void) | null = null;
let isReadPending = false;

// ----------[ Computed ]----------

const valuesKey = computed(() => JSON.stringify(props.values));

// ----------[ Watchers ]----------

watch(valuesKey, read);
watch(() => props.revision, readAgain);

// ----------[ Lifecycle ]----------

onMounted(read);
onBeforeUnmount(forget);

// ----------[ Methods ]----------

function read(): void {
    const requested = ++newestRead;

    cancelRead?.();
    isReadPending = false;

    if (state.value === "failed") state.value = "waiting";

    isReading.value = true;

    router.reload({
        only: readNames(),
        data: props.values,
        preserveErrors: true,
        preserveUrl: props.transient,
        onCancelToken: (token) => (cancelRead = token.cancel),
        onSuccess: () => isNewest(requested) && showRead(),
        onError: (errors) => isNewest(requested) && failWithErrors(errors),
        onHttpException: () => failUnlessSuperseded(requested),
        onNetworkError: () => failUnlessSuperseded(requested),
        onFinish: () => finishRead(requested),
    });
}

function readNames(): string[] {
    return [props.only].flat();
}

function isNewest(requested: number): boolean {
    return requested === newestRead;
}

function finishRead(requested: number): void {
    if (!isNewest(requested)) return;

    isReading.value = false;

    if (isReadPending) read();
}

function readAgain(): void {
    if (isReading.value) {
        isReadPending = true;

        return;
    }

    read();
}

function forget(): void {
    newestRead++;
    cancelRead?.();
    cancelRead = null;
    isReadPending = false;

    if (!props.transient) return;

    for (const name of readNames()) router.replaceProp(name, forgetRecordReply);
}

function forgetRecordReply(value: unknown): unknown {
    return isRecordReply(value) ? null : value;
}

function isRecordReply(value: unknown): boolean {
    return typeof value === "object" && value !== null && "id" in value && value.id === props.values.record;
}

function failUnlessSuperseded(requested: number): false {
    if (isNewest(requested)) fail();

    return false;
}

function showRead(): void {
    state.value = "read";
}

function failWithErrors(errors: Record<string, string>): void {
    failure.value = Object.values(errors)[0] ?? FAILED;
    state.value = "failed";
}

function fail(): void {
    failure.value = FAILED;
    state.value = "failed";
}
</script>

<template>
    <Dialog open :title="title" :size="size" @close="emit('close')">
        <template v-if="$slots.header" #header="{ titleId }">
            <slot name="header" :title-id="titleId" />
        </template>
        <SwitchCase :value="state">
            <template #waiting>
                <DialogLoading :label="waitingText" data-reading-wait />
            </template>
            <template #failed>
                <div class="flex items-center justify-between gap-3 px-5 py-4" role="alert" data-reading-failure>
                    <p class="text-body text-text-3" v-text="failure" />
                    <SecondaryButton data-reading-retry @click="read">{{ TRY_AGAIN }}</SecondaryButton>
                </div>
            </template>
            <template #read>
                <SettledContent><slot :is-reading="isReading" /></SettledContent>
            </template>
        </SwitchCase>
        <template v-if="$slots.summary && state === 'read'" #secondary><slot name="summary" /></template>
        <template v-if="closeLabel || $slots.actions" #footer>
            <template v-if="closeLabel">
                <GhostButton @click="emit('close')">{{ closeLabel }}</GhostButton>
            </template>
            <template v-if="state === 'read'"><slot name="actions" /></template>
        </template>
    </Dialog>
</template>
