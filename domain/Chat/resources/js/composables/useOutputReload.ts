import { onBeforeUnmount, watch } from "vue";
import { reloadAutomatically } from "@shared/automaticRequests";

/** How often what a running record prints is read again, in milliseconds. */
const RELOAD_MS = 2000;

/**
 * Reads the dock again every two seconds while an open card shows a record that runs, so what it prints comes in.
 */
export function useOutputReload(isReading: () => boolean): void {
    let timer: number | undefined;

    function follow(isOn: boolean): void {
        window.clearInterval(timer);

        if (isOn) timer = window.setInterval(readDock, RELOAD_MS);
    }

    function readDock(): void {
        if (document.visibilityState === "visible") reloadAutomatically({ only: ["dock"] });
    }

    watch(isReading, follow, { immediate: true });
    onBeforeUnmount(() => window.clearInterval(timer));
}
