import { router } from "@inertiajs/vue3";
import { shallowRef } from "vue";

/**
 * The attribute that names a control which shows that the request its press sent is on its way.
 */
export const CONTROL_ATTRIBUTE = "data-control";

/**
 * How long a read waits before its control shows it, so a quick one does not flicker, in milliseconds.
 */
const READ_DELAY_MILLISECONDS = 120;

/**
 * Notes each control that is pressed, and holds it busy for the Inertia visit its press started until that visit
 * finishes: a write at once, a read after a moment.
 */
class PressedControlRegistry {
    private readonly busyKeys = shallowRef<ReadonlySet<string>>(new Set());
    private readonly keysByVisit = new Map<string, string>();
    private readonly timersByVisit = new Map<string, number>();
    private pressedKey: string | null = null;

    watch(): void {
        document.addEventListener("click", (event) => this.notePress(event), true);
        router.on("start", ({ detail: { visit } }) => this.holdPressed(visit.id, visit.method));
        router.on("finish", ({ detail: { visit } }) => this.release(visit.id));
    }

    isBusy(key: string): boolean {
        return this.busyKeys.value.has(key);
    }

    private notePress(event: MouseEvent): void {
        const control = event.target instanceof Element ? event.target.closest(`[${CONTROL_ATTRIBUTE}]`) : null;

        this.pressedKey = control?.getAttribute(CONTROL_ATTRIBUTE) ?? null;
        window.setTimeout(() => (this.pressedKey = null));
    }

    private holdPressed(visitId: string, method: string): void {
        if (this.pressedKey === null) return;

        const key = this.pressedKey;

        this.keysByVisit.set(visitId, key);

        if (method === "get") {
            const timer = window.setTimeout(() => this.markBusy(key), READ_DELAY_MILLISECONDS);

            this.timersByVisit.set(visitId, timer);

            return;
        }

        this.markBusy(key);
    }

    private release(visitId: string): void {
        const key = this.keysByVisit.get(visitId);

        window.clearTimeout(this.timersByVisit.get(visitId));
        this.timersByVisit.delete(visitId);
        this.keysByVisit.delete(visitId);

        if (key === undefined) return;

        const kept = new Set(this.busyKeys.value);

        kept.delete(key);
        this.busyKeys.value = kept;
    }

    private markBusy(key: string): void {
        this.busyKeys.value = new Set([...this.busyKeys.value, key]);
    }
}

/**
 * The controls of the page and the requests their presses sent.
 */
export const pressedControlRegistry = new PressedControlRegistry();
