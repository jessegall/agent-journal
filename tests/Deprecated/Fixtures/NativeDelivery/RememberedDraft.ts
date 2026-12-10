import { useRememberedRef } from "@shared/scopedHistoryKey";

export function useDraft(key: string) {
    return useRememberedRef({ text: "" }, key);
}
