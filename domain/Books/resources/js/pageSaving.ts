import { ref } from "vue";
import type { SavingState } from "@components/editor/useTextSaving";

/**
 * How far the page that is written in is saved, for the bar above it, with what saves it again. None while no page is
 * written in.
 */
export const pageSaving = ref<{ state: SavingState; save: () => void } | null>(null);
