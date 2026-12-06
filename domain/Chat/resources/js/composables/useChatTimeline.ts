import { router, usePage } from "@inertiajs/vue3";
import type { InfiniteScrollRef, ReloadOptions } from "@inertiajs/core";
import type { ChatItemsPageData, ConversationData } from "@generated/types/chat";
import type { ScrollReadFailureData } from "@generated/types/chat";
import { onInboxAccessEnded } from "@shared/inboxAccess";
import { computed, nextTick, onScopeDispose, ref, watch } from "vue";
import type { Ref } from "vue";
import { useChatScrollScope } from "./useChatScrollScopes";
import type { ChatReadingPosition } from "./chatReadingPosition";

type History = ChatItemsPageData | ScrollReadFailureData;

export function useChatTimeline(
    conversation: Readonly<Ref<ConversationData | undefined>>,
    slot: string,
    binding: () => string | undefined,
    record: () => string | undefined,
    onArrivals: (entries: ChatItemsPageData["entries"]) => void,
    onReceipts: (entries: ChatItemsPageData["entries"]) => void,
) {
    const page = usePage();
    const accessEnded = ref(false);
    const inbox = computed(() => accessEnded.value ? undefined : conversation.value?.inboxId);
    const registration = useChatScrollScope(slot, inbox, binding, record);
    const failed = ref(false);
    const reading = ref(false);
    let cancel: (() => void) | undefined;
    let dirty = false;
    let bridgePages = 0;
    let pendingStep: (() => void) | undefined;
    let refused = false;
    const anchored = ref(false);
    const restore = ref<ChatReadingPosition>();
    const position = ref<ChatReadingPosition>();
    const showingNewer = ref(false);
    const rememberKey = computed(() => "chat-position:" + slot + ":" + inbox.value);
    const scroller = ref<InfiniteScrollRef | null>(null);
    const receiptIds = ref<string[]>([]);
    const retainedLimit = 150;

    const history = computed(() => {
        const scope = registration.scope.value;
        if (scope === undefined) return undefined;
        return page.props[scope.history] as History | undefined;
    });
    const ready = computed(() => {
        const scope = registration.scope.value;
        const response = history.value;
        return scope !== undefined && response?.status === "ready" && "entries" in response && response.scope === scope.history
            && page.scrollProps?.[scope.history] !== undefined;
    });
    const entries = computed(() => {
        const response = history.value;
        return ready.value && response !== undefined && "entries" in response ? response.entries : [];
    });

    const parameters = computed<ReloadOptions>(() => {
        const scope = registration.scope.value;
        return {
            data: { occurrence: scope?.token },
            onCancelToken: (token) => (cancel = token.cancel),
            onStart: () => {
                failed.value = false;
                reading.value = true;
            },
            onNetworkError: readFailed,
            onHttpException: readFailed,
            onFinish: () => {
                cancel = undefined;
                reading.value = false;
                const next = pendingStep;
                pendingStep = undefined;
                if (next !== undefined && !accessEnded.value && !failed.value) void nextTick(next);
                else void nextTick(drain);
            },
        };
    });

    function readFailed(): false {
        failed.value = true;
        return false;
    }

    function seed(at?: ChatReadingPosition): void {
        const scope = registration.scope.value;

        if (scope === undefined || reading.value) return;

        router.reload({
            ...parameters.value,
            only: [scope.history],
            reset: [scope.history],
            preserveUrl: true,
            preserveErrors: true,
            data: { occurrence: scope.token, chatAnchor: at?.entryId },
            onSuccess: () => {
                if (!ready.value) return;
                anchored.value = at !== undefined;
                restore.value = at;
                showingNewer.value = anchored.value;
                if (receiptIds.value.length > 0) pendingStep = review;
            },
        });
    }

    function keepPosition(next: ChatReadingPosition | undefined): void {
        position.value = next;
        router.remember(next, rememberKey.value);
    }

    function latest(): void {
        keepPosition(undefined);
        seed();
    }

    function older(): void {
        if (reading.value) return;
        if (entries.value.length >= retainedLimit && position.value !== undefined) seed(position.value);
        else scroller.value?.fetchPrevious();
    }

    function drain(): void {
        const scope = registration.scope.value;

        if (scope === undefined || reading.value || failed.value || !dirty) return;
        dirty = false;
        bridgePages = 0;

        if (anchored.value) {
            showingNewer.value = true;
            review();
            return;
        }

        if (!scroller.value?.hasNext()) {
            seed(position.value);
            return;
        }

        forward();
    }

    function forward(): void {
        const count = entries.value.length;
        const newest = entries.value.at(-1)?.id;

        if (bridgePages >= 3 || count >= retainedLimit) {
            seed(position.value);
            return;
        }

        bridgePages++;
        scroller.value?.fetchNext({
            onSuccess: () => {
                if (history.value?.status !== "ready") return;
                const current = entries.value;
                const overlap = current.findIndex((entry) => entry.id === newest);
                if (overlap >= 0) onArrivals(current.slice(overlap + 1));
                const response = history.value;
                const hasNewer = "hasNewer" in response && response.hasNewer;
                const isPastShown = hasNewer && current.length > count;
                pendingStep = isPastShown ? forward : review;
            },
        });
    }

    function review(): void {
        const scope = registration.scope.value;
        const shown = history.value;
        const ids = entries.value.slice(-retainedLimit).map((entry) => entry.id);

        if (scope === undefined || shown === undefined || !("entries" in shown)) return;

        router.reload({
            ...parameters.value,
            only: [scope.review],
            preserveUrl: true,
            data: { occurrence: scope.token, entryIds: ids, messageIds: receiptIds.value.slice(0, 20) },
            onSuccess: (response) => {
                if (accessEnded.value || registration.scope.value?.history !== scope.history) return;
                const fresh = response.props[scope.review] as History | undefined;
                if (fresh?.status === "refused") {
                    deny();
                    return;
                }
                if (fresh?.status !== "ready" || !("entries" in fresh) || fresh.scope !== scope.review) return;

                const byId = new Map(fresh.entries.map((entry) => [entry.id, entry]));
                const revised = ids.flatMap((id) => {
                    const entry = byId.get(id);
                    return entry === undefined ? [] : [entry];
                });
                router.replaceProp(scope.history, { ...shown, entries: revised });
                router.replaceProp(scope.review, undefined);
                onReceipts(fresh.entries.filter((entry) =>
                    entry.message !== undefined && receiptIds.value.includes(entry.message.id),
                ));
            },
        });
    }

    function refresh(): void {
        dirty = true;
        drain();
    }

    function retry(): void {
        if (registration.scope.value === undefined) registration.retry();
        else {
            failed.value = false;
            refresh();
        }
    }

    function deny(): void {
        if (refused) return;
        refused = true;
        router.remember(undefined, rememberKey.value);
        accessEnded.value = true;
        cancel?.();
        router.clearHistory();
        router.visit(page.url, { preserveState: true, preserveScroll: true, preserveErrors: true });
    }

    watch(registration.scope, () => {
        pendingStep = undefined;
        cancel?.();
        seed(router.restore<ChatReadingPosition>(rememberKey.value));
    });
    watch(() => history.value?.status, (status) => {
        if (status === "refused") deny();
        if (status === "expired") {
            keepPosition(undefined);
            pendingStep = registration.retire;
        }
    }, { flush: "sync" });
    watch(() => conversation.value?.inboxId, () => {
        refused = false;
        accessEnded.value = false;
    });
    watch(conversation, refresh);
    watch(receiptIds, (ids) => {
        if (ids.length > 0) refresh();
    });
    const stopLive = router.on("live", (event) => {
        if (event.detail.props.includes("chat") || event.detail.props.includes("scriptEditorChat")) refresh();
    });
    const stopAccess = onInboxAccessEnded((lost) => {
        if (lost === conversation.value?.inboxId) deny();
    });
    onScopeDispose(() => {
        stopAccess();
        stopLive();
        cancel?.();
    });

    return {
        entries, accessEnded, scope: registration.scope, ready, parameters, failed, retry, deny, scroller,
        receiptIds, refresh, retire: registration.retire, anchored, restore, showingNewer, keepPosition, older, latest,
    };
}
