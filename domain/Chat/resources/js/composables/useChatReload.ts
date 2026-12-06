import type { ReloadOptions, RequestPayload } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { inject, onScopeDispose, provide } from "vue";
import type { InjectionKey } from "vue";

type ChatRead = Pick<
    ReloadOptions,
    "only" | "reset" | "onStart" | "onCancelToken" | "onSuccess" | "onHttpException" | "onNetworkError"
> & { data?: Exclude<RequestPayload, FormData>; onFinish?: () => void };

export type ChatReload = (read: ChatRead) => void;

const chatReload: InjectionKey<ChatReload> = Symbol("chat reload");

export function provideChatReload(): ChatReload {
    const queued: ChatRead[] = [];
    let timer: ReturnType<typeof setTimeout> | undefined;

    function flush(): void {
        timer = undefined;
        const byOccurrence = new Map<string | undefined, ChatRead[]>();

        for (const read of queued.splice(0)) {
            const value = read.data?.occurrence;
            const occurrence = typeof value === "string" ? value : undefined;
            const group = byOccurrence.get(occurrence) ?? [];
            group.push(read);
            byOccurrence.set(occurrence, group);
        }

        for (const reads of byOccurrence.values()) {
            visitTogether(reads);
        }
    }

    const reload: ChatReload = (read) => {
        queued.push(read);

        // Mounted slots and the tab watch both settle before the page asks for its props.
        timer ??= setTimeout(flush, 0);
    };
    provide(chatReload, reload);

    onScopeDispose(() => {
        clearTimeout(timer);
        queued.length = 0;
    });

    return reload;
}

export function useChatReload(): ChatReload {
    return inject(chatReload, (read) => router.reload({ ...read, preserveUrl: true, preserveErrors: true }));
}

function visitTogether(reads: ChatRead[]): void {
    const active = new Set(reads);
    const data: RequestPayload = Object.assign({}, ...reads.map((read) => read.data));

    router.reload({
        only: [...new Set(reads.flatMap((read) => read.only ?? []))],
        reset: [...new Set(reads.flatMap((read) => read.reset ?? []))],
        data,
        preserveUrl: true,
        preserveErrors: true,
        onCancelToken: (token) => {
            for (const read of active) {
                read.onCancelToken?.({
                    cancel: () => {
                        if (!active.delete(read)) return;

                        read.onFinish?.();
                        if (active.size === 0) token.cancel();
                    },
                });
            }
        },
        onStart: (visit) => {
            for (const read of active) read.onStart?.(visit);
        },
        onSuccess: async (page) => {
            await Promise.all([...active].map((read) => read.onSuccess?.(page)));
        },
        onHttpException: (error) => [...active].map((read) => read.onHttpException?.(error)).includes(false) ? false : undefined,
        onNetworkError: (error) => [...active].map((read) => read.onNetworkError?.(error)).includes(false) ? false : undefined,
        onFinish: () => {
            for (const read of active) read.onFinish?.();
        },
    });
}
