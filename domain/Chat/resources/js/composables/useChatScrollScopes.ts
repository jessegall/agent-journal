import { type ChatReload, useChatReload } from "./useChatReload";
import { router, usePage } from "@inertiajs/vue3";
import { computed, inject, onMounted, onScopeDispose, provide, shallowRef, watch } from "vue";
import type { Ref } from "vue";
import type { ChatScrollScopeData, ChatScrollScopesData, TerminalScrollScopeData } from "@generated/types/chat";
import type { TerminalSelectorData } from "@generated/types/chat";
import { protectedViewGeneration } from "@shared/protectedView";

const chatScrollHost = Symbol("chat scroll host");
let activeHost: ReturnType<typeof makeChatScrollHost> | undefined;

function makeChatScrollHost(reload: ChatReload) {
    const page = usePage<{ chatScrollScopes?: ChatScrollScopesData }>();
    const slots = new Map<string, { inboxId: string; binding?: string; record?: string }>();
    const scopes = shallowRef<ChatScrollScopeData[]>([]);
    const terminals = shallowRef<TerminalScrollScopeData[]>([]);
    const selectors = new Map<string, TerminalSelectorData>();
    let registration = 0;
    let active = false;
    let needsRegistration = false;
    let disposed = false;
    let cancel: (() => void) | undefined;

    function register(): void {
        if (active || disposed || slots.size + selectors.size === 0 || !navigator.onLine) return;

        const requested = registration;
        const positions = [...slots].map(([slot, position]) => {
            const previous = scopes.value.find((scope) => scope.slot === slot && scope.inboxId === position.inboxId);
            return { slot, binding: position.binding, record: position.record, token: previous?.token };
        });

        const outputPlacements = [...selectors].map(([slot, selector]) => {
            const previous = terminals.value.find((scope) => scope.slot === slot && scope.runId === selector.runId);
            return {
                slot,
                runId: selector.runId,
                piece: selector.piece ?? undefined,
                segmentId: selector.segmentId ?? undefined,
                stream: selector.stream ?? undefined,
                token: previous?.token,
            };
        });

        active = true;
        needsRegistration = false;
        reload({
            only: ["chatScrollScopes"],
            data: { registration: requested, slots: [...positions, ...outputPlacements] },
            onCancelToken: (token) => (cancel = token.cancel),
            onSuccess: () => {
                if (requested !== registration) return;

                const scopesFromPage = page.props.chatScrollScopes;
                if (scopesFromPage?.registration !== requested) {
                    needsRegistration = true;
                    return;
                }
                scopes.value = scopesFromPage.scopes;
                terminals.value = scopesFromPage.terminals;
            },
            onHttpException: retryRegistration,
            onNetworkError: retryRegistration,
            onFinish: () => {
                cancel = undefined;
                active = false;
                if (requested !== registration) register();
            },
        });
    }

    function queueRegistration(): void {
        queueMicrotask(register);
    }

    function retryRegistration(): false {
        needsRegistration = true;
        return false;
    }

    function change(slot: string, inboxId: string | undefined, binding?: string, record?: string): void {
        scopes.value = scopes.value.filter((scope) =>
            scope.slot !== slot || (scope.inboxId === inboxId && scope.binding === (binding ?? null) && scope.record === (record ?? null)),
        );
        if (inboxId === undefined) slots.delete(slot);
        else slots.set(slot, { inboxId, binding, record });
        registration++;
        queueRegistration();
    }

    function changeTerminal(slot: string, selector: TerminalSelectorData | undefined): void {
        terminals.value = terminals.value.filter((scope) => scope.slot !== slot);
        if (selector === undefined) selectors.delete(slot);
        else selectors.set(slot, selector);
        registration++;
        queueRegistration();
    }

    function renew(): void {
        scopes.value = [];
        terminals.value = [];
        registration++;
        queueRegistration();
    }

    function retire(slot: string): void {
        scopes.value = scopes.value.filter((scope) => scope.slot !== slot);
        registration++;
        queueRegistration();
    }

    function retry(): void {
        registration++;
        queueRegistration();
    }

    function restored(): void {
        renew();
    }

    function shown(event: PageTransitionEvent): void {
        if (event.persisted) restored();
    }

    function hide(): void {
        scopes.value = [];
        terminals.value = [];
        registration++;
    }

    watch(() => new URL(page.url, "http://journal.local").pathname, renew);
    watch(protectedViewGeneration, renew);
    const stopListening = router.on("navigate", () => {
        if (needsRegistration) register();
    });
    watch(() => page.props?.chatScrollScopes, (snapshot) => {
        if (snapshot?.registration === 0 && (scopes.value.length > 0 || terminals.value.length > 0)) renew();
    });
    onMounted(() => {
        window.addEventListener("online", retry);
        window.addEventListener("pagehide", hide);
        window.addEventListener("pageshow", shown);
        window.addEventListener("popstate", restored);
    });
    onScopeDispose(() => {
        disposed = true;
        cancel?.();
        stopListening();
        window.removeEventListener("online", retry);
        window.removeEventListener("pagehide", hide);
        window.removeEventListener("pageshow", shown);
        window.removeEventListener("popstate", restored);
    });

    return { change, changeTerminal, retry, retire, scopes, terminals };
}

export function provideChatScrollScopes(reload = useChatReload()): void {
    const inherited = inject<ReturnType<typeof makeChatScrollHost> | undefined>(chatScrollHost, undefined);
    if (inherited !== undefined) return;

    const host = activeHost ?? makeChatScrollHost(reload);
    provide(chatScrollHost, host);
    if (activeHost !== undefined || typeof window === "undefined") return;

    activeHost = host;
    onScopeDispose(() => {
        if (activeHost === host) activeHost = undefined;
    });
}

function useChatScrollHost() {
    return inject<ReturnType<typeof makeChatScrollHost> | undefined>(chatScrollHost, undefined) ?? activeHost ?? makeChatScrollHost(useChatReload());
}

export function useChatScrollScope(
    slot: string,
    inbox: Readonly<Ref<string | undefined>>,
    binding: () => string | undefined = () => undefined,
    record: () => string | undefined = () => undefined,
) {
    const host = useChatScrollHost();
    const scope = computed(() => host.scopes.value.find((item) =>
        item.slot === slot && item.inboxId === inbox.value && item.binding === (binding() ?? null) && item.record === (record() ?? null),
    ));

    onMounted(() => {
        watch([inbox, binding, record], ([id, position, key]) => host.change(slot, id, position, key), {
            immediate: true, flush: "sync",
        });
    });
    onScopeDispose(() => host.change(slot, undefined));

    return { scope, retire: () => host.retire(slot), retry: host.retry };
}

export function useTerminalScrollScope(selector: () => TerminalSelectorData) {
    const host = useChatScrollHost();
    const slot = shallowRef<string>();
    const scope = computed(() => host.terminals.value.find((item) => item.slot === slot.value));

    onMounted(() => {
        const name = `terminal-${crypto.randomUUID()}`;
        slot.value = name;
        watch(selector, (selected) => host.changeTerminal(name, selected), { immediate: true, flush: "sync" });
    });
    onScopeDispose(() => {
        if (slot.value !== undefined) host.changeTerminal(slot.value, undefined);
    });

    function renew(): void {
        if (slot.value !== undefined) host.changeTerminal(slot.value, selector());
    }

    return { scope, renew };
}
