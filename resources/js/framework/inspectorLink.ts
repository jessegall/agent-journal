import { router } from "@inertiajs/vue3";
import { watch } from "vue";
import { setWindowFields, windowFields } from "./windowState";

/**
 * Builds a link that opens a record page in the inspector beside the current page, keeping the page's own query: the
 * page's key as inspect and the record's route values.
 */
export function openInspector(page: string, record: Record<string, string>): void {
  const cleared = Object.fromEntries(Object.keys(windowFields("inspector")).map((key) => [key, undefined]));
  setWindowFields("inspector", { ...cleared, ...record, page });
  router.reload({ only: ["inspector", "inspectorSections"], preserveErrors: true });
}

export function closeInspector(): void {
  const cleared = Object.fromEntries(Object.keys(windowFields("inspector")).map((key) => [key, undefined]));
  setWindowFields("inspector", cleared);
  router.reload({ only: ["inspector", "inspectorSections"], preserveErrors: true });
}

/**
 * Calls back once the inspector closes, so the control that opened it can take the focus back.
 */
export function onInspectorClosed(callback: () => void): void {
  watch(
    () => windowFields("inspector").page !== undefined,
    (isOpen, wasOpen) => {
      if (wasOpen && !isOpen) {
        callback();
      }
    },
  );
}
