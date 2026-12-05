import { inject, provide } from "vue";
import { provideRecordProps } from "@/composables/useRecordQuery";

const HOST_KEY = Symbol("journal.host-prop");

/**
 * Marks everything under a window or section host as fed by this prop, so a form inside it asks the server for this
 * prop alone after it sends.
 */
export function provideHostKey(keyName: string): void {
    provide(HOST_KEY, keyName);
    provideRecordProps([keyName]);
}

/**
 * The prop of the host this component is drawn in; a page of its own is fed by its page prop.
 */
export function useHostKey(): string {
    return inject<string>(HOST_KEY, "page");
}
