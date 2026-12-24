import { shallowRef } from "vue";
import type { QuotedWords } from "@shared/quotedWords";

/** The words of a message a new comment is being written on; one at a time on the whole page. */
export const writtenOnMessage = shallowRef<{ messageId: string; words: QuotedWords } | null>(null);
