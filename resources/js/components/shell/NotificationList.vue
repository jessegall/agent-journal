<script setup lang="ts">
import ListSkeleton from "@components/list/ListSkeleton.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import type { NotificationHistoryResetData, NotificationItem } from "@/generated/types/core";
import type { NotificationPage } from "@/generated/types/all";
import { InfiniteScroll, router, useProp } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { MARK_ALL } from "@/composables/notificationStore";
import type { NotificationLoadState } from "@/composables/notificationStore";
import NotificationListItem from "./NotificationListItem.vue";
import HintText from "@components/Text/HintText.vue";

/**
 * The signed-in actor's notifications, newest first across read and unread: each row's title as plain text, an
 * unread marker and weight, an Open link to the server's destination and a Mark read button, two controls of their
 * own. Opening the list marks nothing. A failed first load never shows an empty list or a zero count.
 */
const props = defineProps<{
    id: string;
    state: NotificationLoadState;
    page: NotificationPage | null;
    // The row as the head and this tab's marks know it.
    shownItem: (item: NotificationItem) => NotificationItem;
    // Raised whenever the history must start again from the head.
    historyRestarts: number;
    pending: ReadonlySet<string>;
    canChange: boolean;
    // The row whose Open link was followed last, focused again when the list comes back.
    lastOpenedId: string | undefined;
}>();

const emit = defineEmits<{
    read: [receiptId: string];
    open: [receiptId: string];
    retry: [];
    markAll: [];
}>();

const heading = ref<HTMLElement | null>(null);
const list = ref<HTMLElement | null>(null);

const { value: receipts } = useProp<NotificationPage | NotificationHistoryResetData | null>("notificationReceipts");
const history = computed(() => (receipts.value && "items" in receipts.value ? receipts.value : null));
const isUnavailable = computed(() => receipts.value === null);
const items = computed(() => (history.value?.items ?? props.page?.items ?? []).map(props.shownItem));
const hasNewItems = computed(() => {
    const listed = new Set((history.value?.items ?? []).map((item) => item.id));

    return history.value !== null && (props.page?.items ?? []).some((item) => !listed.has(item.id));
});

/**
 * Reads the history again from the head, dropping the older pages and their scroll position.
 */
function restartHistory(): void {
    router.reload({ only: ["notificationReceipts"], reset: ["notificationReceipts"], preserveUrl: true });
}

watch(() => props.historyRestarts, restartHistory);
watch(receipts, (received) => {
    if (received && "isReset" in received && received.isReset) {
        restartHistory();
    }
});

function openLinkOf(receiptId: string): HTMLElement | null {
    return list.value?.querySelector<HTMLElement>(`[data-open="${receiptId}"]`) ?? null;
}

/**
 * Focuses the list's heading, as the dialog does when it opens and a row does when its controls are gone.
 */
function focusHeading(): void {
    heading.value?.focus();
}

/**
 * Marks the row read; its button goes, so focus moves to the row's Open link, else the list heading.
 */
async function markRead(item: NotificationItem): Promise<void> {
    emit("read", item.id);
    await nextTick();
    (openLinkOf(item.id) ?? heading.value)?.focus();
}

onMounted(() => {
    restartHistory();

    if (props.lastOpenedId !== undefined) {
        openLinkOf(props.lastOpenedId)?.focus();
    }
});

defineExpose({ focusHeading });
</script>

<template>
    <section
        :id="id"
        class="flex w-[min(360px,calc(100vw-32px))] flex-col gap-1"
        aria-labelledby="notifications-heading"
    >
        <h2
            id="notifications-heading"
            ref="heading"
            tabindex="-1"
            class="px-2 pt-2 text-group font-semibold text-text-2"
        >
            Notifications
        </h2>
        <template v-if="state === 'refreshFailed'">
            <RetryNotice class="px-2">
                Couldn't refresh notifications
                <template #action>
                    <Button size="small" variant="bordered" @click="emit('retry')">Retry</Button>
                </template>
            </RetryNotice>
        </template>
        <SwitchCase :value="state">
            <template #loading>
                <ListSkeleton variant="two" lead label="Loading notifications" />
            </template>
            <template #failed>
                <RetryNotice role="alert" stacked class="px-2 py-3">
                    Couldn't load notifications
                    <template #action
                        ><Button size="small" variant="bordered" @click="emit('retry')">Retry</Button></template
                    >
                </RetryNotice>
            </template>
            <template #expired>
                <RetryNotice role="status" stacked class="px-2 py-3">
                    Checking your notifications again…
                    <template #action
                        ><Button size="small" variant="bordered" @click="emit('retry')">Retry</Button></template
                    >
                </RetryNotice>
            </template>
            <template #default>
                <template v-if="hasNewItems">
                    <Button size="small" variant="bordered" @click="restartHistory">New notifications</Button>
                </template>
                <template v-if="isUnavailable">
                    <EmptyState icon="bell" title="Notifications are not available" />
                </template>
                <template v-else-if="page === null || items.length === 0">
                    <EmptyState icon="bell" title="You're all caught up" />
                </template>
                <template v-else>
                    <div class="flex items-center justify-between gap-2 px-2">
                        <template v-if="page.unread === 0">
                            <HintText>All caught up</HintText>
                        </template>
                        <Button
                            size="small"
                            variant="bordered"
                            :pending="pending.has(MARK_ALL)"
                            :disabled="page.unread === 0 || !canChange"
                            @click="emit('markAll')"
                        >
                            Mark all read
                        </Button>
                    </div>
                    <ul ref="list" class="flex max-h-[60vh] flex-col overflow-y-auto">
                        <template v-for="item in items" :key="item.id">
                            <NotificationListItem
                                :item="item"
                                :is-pending="pending.has(item.id)"
                                :can-change="canChange"
                                @read="markRead(item)"
                                @open="emit('open', item.id)"
                            />
                        </template>
                    </ul>
                    <InfiniteScroll v-if="history" data="notificationReceipts" manual only-next preserve-url>
                        <template #next="{ fetch, hasMore, loading }">
                            <template v-if="hasMore">
                                <Button size="small" variant="bordered" :pending="loading" @click="fetch">
                                    Load older
                                </Button>
                            </template>
                        </template>
                    </InfiniteScroll>
                </template>
            </template>
        </SwitchCase>
    </section>
</template>
