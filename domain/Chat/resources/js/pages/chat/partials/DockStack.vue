<script setup lang="ts">
import TextLink from "@components/Text/TextLink.vue";
import { InfiniteScroll, router, usePage, useProp } from "@inertiajs/vue3";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import { undock as undockRoute } from "@generated/routes/chat";
import type { ChatScrollScopeData, ScrollReadFailureData } from "@generated/types/chat";
import type { DockPageData } from "@generated/types/chat";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import type { DockCardEnvelope } from "@shared/dockCards";
import { newRequestId } from "@shared/requestId";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import DockCard from "./DockCard.vue";
import { provideDockFolds } from "../../../dock/dockFolds";

/**
 * The sources docked in this conversation, newest first, as a stack of cards above the composer; with more than one it
 * folds to the newest, and Show all fans it out. Folds are kept by entry and part, so a refresh keeps them; a dock
 * whose grant may be gone empties at once.
 */
const props = defineProps<{ scope: ChatScrollScopeData; refreshOn: object; hostProp: string }>();
const emit = defineEmits<{ refused: []; expired: [] }>();
const page = usePage();
const { value: dock } = useProp<DockPageData | ScrollReadFailureData>(props.scope.dock);

const FOLDS = "chat-dock-folds";
const STACK = `stack:${props.scope.inboxId}`;

const folds = ref<Record<string, boolean>>({});
const failed = ref(false);
let reading = false;
let dirty = false;
let cancel: (() => void) | undefined;

const current = computed(() => {
    const response = dock.value;
    if (response?.status === "ready" && "cards" in response && response.scope === props.scope.dock
        && page.scrollProps?.[props.scope.dock] !== undefined) return response;
    return undefined;
});
const loaded = computed(() => current.value?.cards ?? []);
const isOpen = computed(() => folds.value[STACK] ?? false);
const shown = computed(() => isOpen.value ? loaded.value : loaded.value.slice(0, 1));
const parameters = {
    data: { occurrence: props.scope.token },
    onStart: () => {
        reading = true;
        failed.value = false;
    },
    onCancelToken: (token: { cancel: () => void }) => (cancel = token.cancel),
    onHttpException: failure,
    onNetworkError: failure,
    onFinish: () => {
        reading = false;
        cancel = undefined;
        if (dirty) refresh();
    },
};

function failure(): false {
    failed.value = true;
    return false;
}

function refresh(): void {
    dirty = true;
    if (reading) return;

    dirty = false;
    router.reload({
        ...parameters,
        only: [props.scope.dock],
        reset: [props.scope.dock],
        preserveUrl: true,
        preserveErrors: true,
    });
}

onMounted(() => {
    folds.value =
        readStoredJson("local", FOLDS, (decoded) =>
            typeof decoded === "object" && decoded !== null ? (decoded as Record<string, boolean>) : null,
        ) ?? {};
    refresh();
});
watch(() => props.refreshOn, refresh);
watch(() => dock.value?.status, (status) => {
    if (status === "refused") emit("refused");
    if (status === "expired") emit("expired");
});
const stopLive = router.on("live", (event) => {
    if (event.detail.props.includes(props.hostProp)) refresh();
});
onScopeDispose(() => {
    stopLive();
    dirty = false;
    cancel?.();
});

function fold(path: string, open: boolean): void {
    folds.value = { ...folds.value, [path]: open };
    keepStoredJson("local", FOLDS, folds.value);
}

provideDockFolds({ folds, fold });

function undock(card: DockCardEnvelope): void {
    router.post(
        undockRoute().url,
        {
            inboxId: props.scope.inboxId,
            entryId: card.entryId,
            type: card.source.type,
            id: card.source.id,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: refresh,
            headers: { "Idempotency-Key": newRequestId() },
        },
    );
}
</script>

<template>
    <template v-if="current">
        <InfiniteScroll :data="scope.dock" :params="parameters" manual only-next preserve-url>
            <section v-if="loaded.length > 0" class="mb-2 flex max-h-[40%] min-h-0 flex-none flex-col gap-1.5" aria-label="Docked to this chat">
                <header class="flex items-center gap-2 text-small text-text-3">
                    <Icon name="pin" :size="14" />
                    <span>{{ loaded.length }} docked</span>
                    <span class="flex-1"></span>
                    <template v-if="loaded.length > 1">
                        <Button size="small" variant="ghost" :aria-expanded="isOpen" @click="fold(STACK, !isOpen)">
                            {{ isOpen ? "Fold" : `Show all ${loaded.length}` }}
                        </Button>
                    </template>
                </header>
                <ul class="flex min-h-0 flex-col gap-1.5 overflow-y-auto">
                    <template v-for="(card, index) in shown" :key="card.entryId">
                        <li
                            :class="{
                                'shadow-[0_4px_0_-1px_var(--raised),0_4px_0_0_var(--border-3),0_8px_0_-2px_var(--raised),0_8px_0_-1px_var(--border-3)] rounded-card':
                                    !isOpen && index === 0 && loaded.length > 1,
                            }"
                        >
                            <DockCard v-if="'version' in card" :card="card" @undock="undock(card)" />
                            <p v-else class="p-2 text-small text-text-3">This docked item is too large to display.</p>
                        </li>
                    </template>
                </ul>
            </section>
            <template #next="{ fetch, hasMore, loading }">
                <TextLink v-if="hasMore" variant="quiet" :disabled="loading" @click="fetch">Show more</TextLink>
            </template>
        </InfiniteScroll>
    </template>
    <Button v-if="failed" variant="bare" @click="refresh">Retry dock</Button>
</template>
