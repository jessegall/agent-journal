<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@/components/library/EmptyState.vue";
import ListPager from "@/components/library/ListPager.vue";
import PageHeader from "@/components/library/PageHeader.vue";
import type { IconName } from "@/components/library/Icon.vue";

/**
 * The page of one list: its title and actions, the rows, the empty state while it holds none, and the pager under it.
 */
const props = defineProps<{
    title: string;
    isEmpty: boolean;
    empty: { title: string; text: string; icon?: IconName };
    page?: number;
    lastPage?: number;
    count?: number;
}>();

setLayoutProps({ title: props.title });
</script>

<template>
    <div class="relative flex h-full min-h-0 flex-col" data-list-page>
        <PageHeader :title="title" :count="count">
            <template #actions>
                <slot name="actions" />
            </template>
        </PageHeader>
        <template v-if="isEmpty">
            <div class="relative flex-1">
                <EmptyState :title="empty.title" :text="empty.text" :icon="empty.icon" fill>
                    <slot name="empty-action" />
                </EmptyState>
            </div>
        </template>
        <template v-else>
            <div scroll-region class="min-h-0 flex-1 overflow-y-auto">
                <slot />
            </div>
            <template v-if="page !== undefined && lastPage !== undefined">
                <ListPager :page="page" :last-page="lastPage" />
            </template>
        </template>
    </div>
</template>
