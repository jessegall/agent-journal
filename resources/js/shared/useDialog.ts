import { router, usePage } from "@inertiajs/vue3";
import type { FormDataConvertible, ReloadOptions } from "@inertiajs/core";
import { ref, shallowRef } from "vue";
import type { DialogReferenceData, OpenedAsData } from "@generated/types/core";
import { isExampleOpen, showUnavailable } from "@shared/examplePage";
import { translate } from "@shared/translate";

/**
 * What a dialog is opened with beside its reference: the title it shows until it is read, the values its first read
 * sends, and what its component is given from the page that opened it.
 */
export type DialogOpening = {
    title?: string;
    values?: Record<string, FormDataConvertible>;
    props?: () => Record<string, unknown>;
};

export type OpenedDialog = Required<DialogOpening> & { reference: DialogReferenceData };

export type DialogStatus = "waiting" | "failed" | "read";

/**
 * What the page holds of the open dialog: which one it is, and its own values.
 */
export type DialogValues = { openedAs: OpenedAsData } & Record<string, unknown>;

const VALUE_NAME = "dialog";
const DIALOG_HEADER = "X-Journal-Dialog";
const RECORD_HEADER = "X-Journal-Record";

const opened = shallowRef<OpenedDialog | null>(null);
const stepBefore = shallowRef<OpenedDialog | null>(null);
const content = shallowRef<DialogValues | undefined>();
const status = ref<DialogStatus>("waiting");
const failure = ref("");
const isReading = ref(false);
const newestRead = ref(0);
const cancelRead = shallowRef<(() => void) | null>(null);
const waitingParts = new Map<string, ReloadOptions>();

/**
 * The headers with which a reload reads the open dialog; none while no dialog is open.
 */
export function openDialogHeaders(): Record<string, string> {
    if (!opened.value) return {};

    const { key, recordId } = opened.value.reference;

    return recordId ? { [DIALOG_HEADER]: key, [RECORD_HEADER]: recordId } : { [DIALOG_HEADER]: key };
}

/**
 * The one dialog open over the page: opening it reads what it shows, and closing it leaves nothing of it on the page.
 */
export function useDialog() {
    return { opened, content, status, failure, isReading, open, close, reload, take };
}

/**
 * Opens the dialog in place of the one that is open. One that the same component draws, as the next step of it, keeps what
 * it shows until the new one is read, and stays when that one is refused.
 */
function open(reference: DialogReferenceData, opening: DialogOpening = {}): void {
    if (isExampleOpen()) return showUnavailable();

    const isNextStep = opened.value?.reference.component?.path === reference.component?.path;

    if (opened.value && !isNextStep) close();

    stepBefore.value = content.value ? (stepBefore.value ?? opened.value) : null;
    opened.value = { title: "", values: {}, props: () => ({}), ...opening, reference };
    status.value = isNextStep && content.value ? "read" : "waiting";
    reload();
}

/**
 * Closes the open dialog and drops a read that is under way.
 */
function close(): void {
    newestRead.value++;
    cancelRead.value?.();
    cancelRead.value = null;
    isReading.value = false;
    waitingParts.clear();
    opened.value = null;
    stepBefore.value = null;
    content.value = undefined;

    if (usePage().props[VALUE_NAME]) router.replaceProp(VALUE_NAME, () => null);
}

/**
 * Reads the dialog again, or only the values of it that `only` names. Nothing of the page behind it is read.
 * While the whole dialog is being read, a read of a part waits until that is done.
 */
function reload(asked: ReloadOptions = {}): void {
    const { only = [], data, ...options } = asked;

    if (!opened.value) return;

    const isWhole = only.length === 0;

    if (!isWhole && isReading.value) {
        waitingParts.set(only.join(), asked);

        return;
    }

    const requested = isWhole ? ++newestRead.value : newestRead.value;

    if (isWhole) startWholeRead(data as Record<string, FormDataConvertible> | undefined);

    router.reload({
        preserveErrors: !isWhole,
        preserveUrl: true,
        ...options,
        only: isWhole ? [VALUE_NAME] : only.map((name) => `${VALUE_NAME}.${name}`),
        data: data ?? opened.value.values,
        onCancelToken: (token) => {
            if (isWhole) cancelRead.value = token.cancel;

            options.onCancelToken?.(token);
        },
        onError: (errors) => {
            if (isWhole) refuse(requested, Object.values(errors)[0]);

            options.onError?.(errors);
        },
        onHttpException: () => (isWhole ? fail(requested) : undefined),
        onNetworkError: () => (isWhole ? fail(requested) : undefined),
        onFinish: (visit) => {
            options.onFinish?.(visit);

            if (isWhole && requested === newestRead.value) finishWholeRead();
        },
    });
}

/**
 * Takes the place of the whole read before it, with the values it sends from now on.
 */
function startWholeRead(values?: Record<string, FormDataConvertible>): void {
    if (!opened.value) return;
    if (values) opened.value = { ...opened.value, values };

    cancelRead.value?.();
    isReading.value = true;

    if (status.value === "failed") status.value = "waiting";
}

/**
 * Reads the parts that were asked for in the meantime, the newest of each.
 */
function finishWholeRead(): void {
    const parts = [...waitingParts.values()];

    isReading.value = false;
    waitingParts.clear();

    for (const part of parts) reload(part);
}

/**
 * Takes what a reload of the page brought for the dialog; a page that came without it is read again. A part without the
 * dialog it belongs to is left alone.
 */
function take(brought: Record<string, unknown> | null | undefined): void {
    if (!opened.value) return;

    if (brought === undefined) {
        if (status.value === "read") reload();

        return;
    }

    if (!brought || !isOfOpened(brought)) return;

    content.value = brought;
    status.value = "read";
    stepBefore.value = null;
}

function isOfOpened(brought: Record<string, unknown>): brought is DialogValues {
    const openedAs = brought.openedAs as OpenedAsData | undefined;
    const reference = opened.value?.reference;

    return (
        openedAs !== undefined &&
        openedAs.key === reference?.key &&
        (openedAs.recordId ?? null) === (reference.recordId ?? null)
    );
}

/**
 * Takes the refusal of a read: the step before the refused one stays and shows it, and without one the dialog says it.
 */
function refuse(requested: number, message?: string): void {
    if (requested !== newestRead.value) return;

    if (!stepBefore.value) {
        fail(requested, message);

        return;
    }

    opened.value = stepBefore.value;
    stepBefore.value = null;
}

function fail(requested: number, message?: string): false {
    if (requested === newestRead.value) {
        failure.value = message ?? translate("core.frontend.dialog.reading.failed");
        status.value = "failed";
    }

    return false;
}
