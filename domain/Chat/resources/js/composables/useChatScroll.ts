import { nextTick, onMounted, onUnmounted, watch, type Ref, type WatchSource } from "vue";

const ANCHOR_INSET = 16;
const BOTTOM_MARGIN = 8;

export function useChatScroll(
    log: Readonly<Ref<HTMLElement | null>>,
    content: Readonly<Ref<HTMLElement | null>>,
    spacer: Readonly<Ref<HTMLElement | null>>,
    rowKeys: WatchSource<string[]>,
    pendingKey: WatchSource<string | undefined>,
    ownKey: WatchSource<string | undefined>,
): void {
    let mode: "anchored" | "following" | "free" = "following";
    let anchor: string | undefined;
    let ownBeforeSend: string | undefined;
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
            place();
        }
    }

    function place(): void {
        const element = log.value;
        const rows = content.value;
        const room = spacer.value;

        if (element === null || rows === null || room === null || mode === "free") {
            return;
        }

        if (mode === "anchored" && anchor !== undefined) {
            const row = rows.querySelector<HTMLElement>(`[data-scroll-key="${CSS.escape(anchor)}"]`);

            if (row !== null) {
                const top = Math.max(0, row.offsetTop - ANCHOR_INSET);
                const needed = top + element.clientHeight - rows.offsetHeight;

                if (needed > 0) {
                    room.style.height = `${needed}px`;
                    to(element, top);

                    return;
                }
            }
        }

        anchor = undefined;
        mode = "following";
        room.style.height = "0px";
        to(element, Math.max(0, element.scrollHeight - element.clientHeight));
    }

    watch([rowKeys, pendingKey, ownKey], ([keys, sent, own], [previous, lastSent]) => {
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
            ownBeforeSend = own;
        } else if (sent === undefined && anchor === lastSent) {
            anchor = own === ownBeforeSend ? undefined : own;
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

            place();
        });
    });

    onMounted(() => {
        place();
        log.value?.addEventListener("scroll", scrolled, { passive: true });

        const canWatchSizes = typeof ResizeObserver !== "undefined" && content.value !== null && log.value !== null;

        if (canWatchSizes) {
            observer = new ResizeObserver(place);
            observer.observe(content.value);
            observer.observe(log.value);
        }
    });

    onUnmounted(() => {
        log.value?.removeEventListener("scroll", scrolled);
        observer?.disconnect();
    });
}
