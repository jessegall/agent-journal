<script setup lang="ts">
import { nextTick, onMounted, ref, useTemplateRef } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import AccountCard from "../../components/account/AccountCard.vue";
import type { AccountShowPage, AccountsIndexPage } from "@generated/types/agents";

/**
 * The accounts agents work on: a card for each, with its limits as bars, and in the top bar the button that adds one.
 */

// ----------[ Setup ]----------

const props = defineProps<AccountsIndexPage & Partial<Pick<AccountShowPage, "shownAccountId">>>();

const MARK_MILLISECONDS = 1500;

// ----------[ State ]----------

const markedId = ref(props.shownAccountId);
const cards = useTemplateRef<HTMLElement>("cards");

// ----------[ Lifecycle ]----------

onMounted(showMarked);

// ----------[ Methods ]----------

async function showMarked(): Promise<void> {
    if (markedId.value === undefined) return;

    await nextTick();
    cards.value?.querySelector(`[data-account="${markedId.value}"]`)?.scrollIntoView({ block: "nearest" });
    window.setTimeout(() => (markedId.value = undefined), MARK_MILLISECONDS);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-accounts-page>
        <PageHeader :title="title" :count="accounts.length">
            <template #actions><PageActionButton :action="addAction" /></template>
        </PageHeader>
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <template v-if="accounts.length === 0">
                <p class="m-0 px-3 pt-3 text-body text-text-2 sm:px-6 sm:pt-6">{{ emptyLine }}</p>
            </template>
            <div
                ref="cards"
                class="grid max-w-270 grid-cols-1 gap-3 p-3 sm:grid-cols-[repeat(auto-fill,minmax(300px,1fr))] sm:p-6"
            >
                <template v-for="account in accounts" :key="account.id">
                    <AccountCard :account="account" :is-marked="account.id === markedId" :data-account="account.id" />
                </template>
            </div>
        </div>
    </div>
</template>
