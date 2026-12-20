import { router, type InertiaForm } from "@inertiajs/vue3";
import type { FormDataConvertible, VisitOptions } from "@inertiajs/core";
import type { NextStepData } from "@generated/types/core";
import { useDialog } from "@shared/useDialog";

type StepValues = Record<string, FormDataConvertible>;

/**
 * Goes on to the step, read with the values: its dialog opens in place of the open one, its address is visited, and one that
 * names neither closes the open dialog.
 */
export function goToStep(step: Pick<NextStepData, "href" | "dialog">, values: StepValues = {}): void {
    const dialog = useDialog();

    if (step.dialog) dialog.open(step.dialog, { values });
    else if (step.href) router.visit(step.href, { data: values });
    else dialog.close();
}

/**
 * Sends the form of a step, which the server answers with the step after it. A refusal keeps the step as it is filled in.
 */
export function postToStep<T extends StepValues>(
    form: InertiaForm<T>,
    href: string,
    step: NextStepData,
    options: Partial<VisitOptions> = {},
): void {
    const next = step.dialog ? { nextDialog: step.dialog.key } : { next: step.href };

    form.transform((values) => ({ ...values, ...next })).post(href, {
        only: step.dialog ? ["errors"] : [],
        preserveScroll: true,
        ...options,
        preserveState: step.dialog ? true : (options.preserveState ?? "errors"),
    });
}
