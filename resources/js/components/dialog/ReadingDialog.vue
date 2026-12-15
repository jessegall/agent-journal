<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";

/**
 * A dialog that reads the page value it shows when it opens and again when its values change: a wait while the first
 * read runs, what went wrong with Try again when a read fails, and its content once it is read. Its title and size go
 * to the dialog as they are given.
 */

// ----------[ Types ]----------

type ReadState = "waiting" | "failed" | "read";

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        title: string;
        size?: "sm" | "md" | "lg";
        only: string;
        waitingText: string;
        closeLabel: string;
        values?: Record<string, string>;
    }>(),
    {
        size: "md",
        values: () => ({}),
    },
);

defineSlots<{
    default?: (props: { isReading: boolean }) => unknown;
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

// ----------[ Computed ]----------

const valuesKey = computed(() => JSON.stringify(props.values));

// ----------[ Watchers ]----------

watch(valuesKey, read);

// ----------[ Lifecycle ]----------

onMounted(read);

// ----------[ Methods ]----------

function read(): void {
    const requested = ++newestRead;

    cancelRead?.();

    if (state.value === "failed") state.value = "waiting";

    isReading.value = true;

    router.reload({
        only: [props.only],
        data: props.values,
        preserveErrors: true,
        onCancelToken: (token) => (cancelRead = token.cancel),
        onSuccess: () => isNewest(requested) && showRead(),
        onError: (errors) => isNewest(requested) && failWithErrors(errors),
        onHttpException: () => failUnlessSuperseded(requested),
        onNetworkError: () => failUnlessSuperseded(requested),
        onFinish: () => finishRead(requested),
    });
}

function isNewest(requested: number): boolean {
    return requested === newestRead;
}

function finishRead(requested: number): void {
    if (isNewest(requested)) isReading.value = false;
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
        <SwitchCase :value="state">
            <template #waiting>
                <div class="px-5 py-4" data-reading-wait><LoadingText :text="waitingText" /></div>
            </template>
            <template #failed>
                <div class="flex items-center justify-between gap-3 px-5 py-4" role="alert" data-reading-failure>
                    <p class="text-body text-text-3" v-text="failure" />
                    <SecondaryButton data-reading-retry @click="read">{{ TRY_AGAIN }}</SecondaryButton>
                </div>
            </template>
            <template #read><slot :is-reading="isReading" /></template>
        </SwitchCase>
        <template #footer>
            <GhostButton @click="emit('close')">{{ closeLabel }}</GhostButton>
            <template v-if="state === 'read'"><slot name="actions" /></template>
        </template>
    </Dialog>
</template>
