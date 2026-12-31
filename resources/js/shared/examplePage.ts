import { http, usePage } from "@inertiajs/vue3";
import { HttpCancelledError, type HttpRequestConfig } from "@inertiajs/core";
import { shallowRef } from "vue";
import type { CreationFormData, ExampleFrameData, PageActionData } from "@/generated/types/core";
import { translate } from "@shared/translate";

// What holds while a page shows its example: nothing changes, and a press shows what it would do.

/** The header that notifies the journal that a request comes from an example. */
export const EXAMPLE_HEADER = "Journal-Example";

/** The path all examples lie under. */
const FOLDER = "/examples/";

/** What the id of every made-up record begins with. */
const MADE_UP_ID = /example(?::|%3A)/i;

/** The one address that also works from an example. */
const SIGN_OUT = "/logout";

/** How long after a press a request still belongs to it, in milliseconds. */
const PRESS_MILLISECONDS = 500;

/** What a press would have done, with the place of the control that was pressed. */
export type ExampleHint = { text: string; place: DOMRect };

/** The hint that shows now; none while none does. */
export const shownHint = shallowRef<ExampleHint | null>(null);

const lastPress = shallowRef<{ control: Element; at: number } | null>(null);

/** Whether the page shown is an example; a page may have a value of its own named example. */
export function isExampleOpen(): boolean {
    const props = usePage()?.props as { example?: Partial<ExampleFrameData> | null } | undefined;

    return props?.example?.closeHref !== undefined;
}

/** Whether the address is one of an example. */
export function isExampleAddress(address: string): boolean {
    return pathOf(address).startsWith(FOLDER);
}

/** Whether the address names a made-up record outside the examples. */
export function namesMadeUpRecord(address: string): boolean {
    return MADE_UP_ID.test(address) && !isExampleAddress(address);
}

/** Whether a request of the method to the address may leave an example: one that only reads, or signing out. */
export function mayLeaveExample(method: string, address: string): boolean {
    return pathOf(address) === SIGN_OUT || (method.toLowerCase() === "get" && !namesMadeUpRecord(address));
}

/** Whether choosing the action in an example would only take the user to another page. */
export function isWayOut(action: PageActionData): boolean {
    return action.dialog === null && action.href !== null && mayLeaveExample(action.method, action.href);
}

/** What the action would do, in the words of its own label; one that opens a dialog for something new says so. */
export function wordsOf(action: PageActionData, form: CreationFormData | null, setting?: string): string {
    if (setting !== undefined) {
        return translate("core.frontend.example.would_set", { setting, value: action.label });
    }

    const isAboutRecord = MADE_UP_ID.test(JSON.stringify([action.dialog, action.href, form?.url]));

    if (action.dialog !== null && !isAboutRecord) return wouldOpen(action.label);

    return wouldDo(action.label);
}

/** That a dialog with the title would open. */
export function wouldOpen(title: string): string {
    return translate("core.frontend.example.would_open", { dialog: title });
}

/** That the action with the label would run. */
export function wouldDo(label: string): string {
    return translate("core.frontend.example.would", { action: label.charAt(0).toLowerCase() + label.slice(1) });
}

/** Shows the words beside the control that was pressed last. */
export function showHint(text: string): void {
    const control = lastPress.value?.control ?? document.activeElement ?? document.body;

    shownHint.value = { text, place: control.getBoundingClientRect() };
}

/** Says that the example has to be closed first, when a user pressed something; what goes by itself is held in silence. */
export function askToClose(): void {
    const isPressed = lastPress.value !== null && Date.now() - lastPress.value.at < PRESS_MILLISECONDS;

    if (isPressed) showHint(translate("core.frontend.example.close_first"));
}

/** Holds each request that would change something, and names the example on the others. */
export function heldInExample(config: HttpRequestConfig): HttpRequestConfig {
    if (!isExampleOpen()) return config;

    if (!mayLeaveExample(config.method, config.url)) {
        askToClose();

        throw new HttpCancelledError("Nothing leaves an example.", config.url);
    }

    return { ...config, headers: { ...config.headers, [EXAMPLE_HEADER]: "1" } };
}

/** Watches every press, link and form of the page, and every request it makes, for as long as the tab is open. */
export function watchExamples(): void {
    http.onRequest(heldInExample);

    document.addEventListener("pointerdown", notePress, true);
    document.addEventListener("keydown", notePress, true);
    document.addEventListener("click", holdLink, true);
    document.addEventListener("submit", holdForm, true);
}

/** Keeps the control that is pressed, so the hint can stand beside it. */
export function notePress(event: Event): void {
    if (!isExampleOpen() || !(event.target instanceof Element)) return;

    shownHint.value = null;
    lastPress.value = { control: event.target.closest("a, button, [role]") ?? event.target, at: Date.now() };
}

/** Holds a link to a made-up record, which has no page of its own, such as one that saves it as a file. */
export function holdLink(event: Event): void {
    const link = event.target instanceof Element ? event.target.closest("a[href]") : null;

    if (link === null || !isExampleOpen() || !namesMadeUpRecord(link.getAttribute("href") ?? "")) return;

    event.preventDefault();
    event.stopPropagation();

    const label = link.textContent.trim();

    showHint(link.hasAttribute("download") ? wouldDo(label) : wouldOpen(label));
}

/** Holds a form the browser would send by itself. */
export function holdForm(event: Event): void {
    const form = event.target;

    if (!isExampleOpen() || !(form instanceof HTMLFormElement) || form.method === "get") return;

    event.preventDefault();
}

function pathOf(address: string): string {
    return new URL(address, window.location.origin).pathname;
}
