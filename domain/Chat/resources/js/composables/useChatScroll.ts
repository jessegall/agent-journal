import { nextTick, onMounted, onUnmounted, watch, type Ref, type WatchSource } from "vue";

const ANCHOR_INSET = 16;
const BOTTOM_MARGIN = 8;

export function useChatScroll(
    log: Readonly<Ref<HTMLElement | null>>,
    content: Readonly<Ref<HTMLElement | null>>,
    spacer: Readonly<Ref<HTMLElement | null>>,
    itemKeys: WatchSource<string[]>,
    pendingKey: WatchSource<string | undefined>,
    viewerKey: WatchSource<string | undefined>,
): void {
    let mode: "anchored" | "following" | "free" = "following";
    let anchor: string | undefined;
    let viewerBeforeSend: string | undefined;
    let placedAt = 0;
    let observer: ResizeObserver | undefined;

    function to(element: HTMLElement, top: number): void {
        element.scrollTop = top;
        placedAt = element.scrollTop;
    }

    function scrolled(): void {
        const element = log.value;

        if (element === null || Math.abs(element.scrollTop - placedAt) < 1) {
            return;
        }

        placedAt = element.scrollTop;
        const atBottom = element.scrollHeight - element.clientHeight - placedAt <= BOTTOM_MARGIN;

        if (!atBottom) {
            mode = "free";
        } else if (mode === "free") {
            mode = anchor === undefined ? "following" : "anchored";
            position();
        }
    }

    function position(): void {
        const element = log.value;
        const items = content.value;
        const filler = spacer.value;

        if (element === null || items === null || filler === null || mode === "free") {
            return;
        }

        if (mode === "anchored" && anchor !== undefined) {
            const item = items.querySelector<HTMLElement>(`[data-scroll-key="${CSS.escape(anchor)}"]`);

            if (item !== null) {
                const top = Math.max(0, item.offsetTop - ANCHOR_INSET);
                const needed = top + element.clientHeight - items.offsetHeight;

                if (needed > 0) {
                    filler.style.height = `${needed}px`;
                    to(element, top);

                    return;
                }
            }
        }

        anchor = undefined;
        mode = "following";
        filler.style.height = "0px";
        to(element, Math.max(0, element.scrollHeight - element.clientHeight));
    }

    watch([itemKeys, pendingKey, viewerKey], ([keys, sent, viewer], [previous, lastSent]) => {
        const element = log.value;

        if (element === null) {
            return;
        }

        const heightBefore = element.scrollHeight;
        const loadedAbove = previous.length > 0 && keys.at(-1) === previous.at(-1) && keys[0] !== previous[0];
        const justSent = sent !== undefined && sent !== lastSent;

        if (justSent) {
            mode = "anchored";
            anchor = sent;
            viewerBeforeSend = viewer;
        } else if (sent === undefined && anchor === lastSent) {
            anchor = viewer === viewerBeforeSend ? undefined : viewer;
        }

        void nextTick(() => {
            if (justSent) {
                content.value
                    ?.querySelector<HTMLElement>(`[data-scroll-key="${CSS.escape(sent)}"]`)
                    ?.classList.add("chat-message-land");
            }

            if (mode === "free" && loadedAbove) {
                to(element, element.scrollTop + element.scrollHeight - heightBefore);
            }

            position();
        });
    });

    onMounted(() => {
        position();
        log.value?.addEventListener("scroll", scrolled, { passive: true });

        const canWatchSizes = typeof ResizeObserver !== "undefined" && content.value !== null && log.value !== null;

        if (canWatchSizes) {
            observer = new ResizeObserver(position);
            observer.observe(content.value);
            observer.observe(log.value);
        }
    });

    onUnmounted(() => {
        log.value?.removeEventListener("scroll", scrolled);
        observer?.disconnect();
    });
}
