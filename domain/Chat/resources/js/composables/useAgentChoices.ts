import { router, usePage, useProp } from "@inertiajs/vue3";
import type { ReloadOptions } from "@inertiajs/core";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import type { Ref } from "vue";
import type { AgentChoiceScopeData, AgentPageData } from "@generated/types/chat";
import type { ScrollReadFailureData } from "@generated/types/core";
import { useAppContext } from "@shared/appContext";
import { onReconnected } from "@shared/retainedPages";

const choicesProp = "agentChoices";
type ChoiceFilters = Omit<AgentChoiceScopeData, "viewer">;

export function useAgentChoices(open: Readonly<Ref<boolean>>, filters: Readonly<Ref<ChoiceFilters>>) {
    const page = usePage();
    const { viewer } = useAppContext();
    const { value: answer } = useProp<AgentPageData | ScrollReadFailureData>(choicesProp);
    const requestId = ref(0);
    const failed = ref(false);
    let cancel: (() => void) | undefined;
    let active = false;
    let dirty = false;

    const current = computed(() => {
        const scope = filters.value;
        const read = answer.value;
        if (!open.value || read?.status !== "ready" || !("agents" in read) || read.requestId !== requestId.value) {
            return undefined;
        }
        if (read.scope?.viewer !== "user:" + viewer.value.id || read.scope.search !== scope.search
            || read.scope.filter !== scope.filter
            || read.scope.showsRetired !== scope.showsRetired || page.scrollProps?.[choicesProp] === undefined) {
            return undefined;
        }
        return read;
    });
    const agents = computed(() => current.value?.agents ?? []);
    const params = computed<ReloadOptions>(() => {
        const { search, filter, showsRetired } = filters.value;
        return {
            data: {
                requestId: requestId.value,
                choiceSearch: search,
                choiceFilter: filter,
                showsRetired: showsRetired ? 1 : 0,
            },
            onStart: () => (active = true),
            onCancelToken: (token) => (cancel = token.cancel),
            onNetworkError: fail,
            onHttpException: fail,
            onFinish: finish,
        };
    });

    function fail(): false {
        failed.value = true;
        return false;
    }

    function finish(): void {
        active = false;
        cancel = undefined;
        if (dirty && open.value) read();
    }

    function read(): void {
        if (!open.value || active) return;

        dirty = false;
        failed.value = false;
        requestId.value++;
        router.reload({
            ...params.value,
            only: [choicesProp],
            reset: [choicesProp],
            preserveUrl: true,
            preserveErrors: true,
            onSuccess: () => {
                if (current.value === undefined) fail();
            },
        });
    }

    function refresh(): void {
        if (!open.value) return;

        dirty = true;
        read();
    }

    watch([open, filters, () => viewer.value.id], () => {
        requestId.value++;
        dirty = open.value;
        cancel?.();
        if (dirty) read();
    }, { flush: "sync" });

    watch(() => answer.value, (read) => {
        if (open.value && read?.status === "expired" && read.requestId === requestId.value) refresh();
    });

    const stopLive = router.on("live", (event) => {
        if (event.detail.props.includes("chat") || event.detail.props.includes("scriptEditorChat")) refresh();
    });
    const stopWrites = router.on("finish", (event) => {
        if (event.detail.visit.method !== "get") refresh();
    });
    onReconnected(refresh);
    onMounted(() => window.addEventListener("online", refresh));
    onScopeDispose(() => {
        dirty = false;
        cancel?.();
        stopLive();
        stopWrites();
        window.removeEventListener("online", refresh);
    });

    return { agents, ready: computed(() => current.value !== undefined), params, requestId, failed, refresh };
}
