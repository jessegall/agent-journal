<script setup lang="ts">
import { nextTick, onMounted, ref, useTemplateRef } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { offerPageDialogs, provideActionScope } from "@shared/usePageActions";
import AccountCard from "../../components/account/AccountCard.vue";
import AddAccountCard from "../../components/account/AddAccountCard.vue";
import AddAccountDialog from "../../components/account/AddAccountDialog.vue";
import type { AccountShowPage, AccountsIndexPage } from "@generated/types/agents";
import type { PageActionData } from "@generated/types/core";

/**
 * The accounts agents work on: a card for each, with its limits as bars, and last the card that adds one.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<AccountsIndexPage> & Partial<Pick<AccountShowPage, "shownAccountId">>>();

const MARK_MILLISECONDS = 1500;

// ----------[ State ]----------

const isAdding = ref(false);
const markedId = ref(props.shownAccountId);
const cards = useTemplateRef<HTMLElement>("cards");

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => [], openOther: openDialog });
offerPageDialogs({ declares: isAddDialog, open: openDialog });
onMounted(showMarked);

// ----------[ Methods ]----------

function isAddDialog(action: PageActionData): boolean {
    return action.dialog?.key === props.addAccount.dialog.key;
}

function openDialog(): void {
    isAdding.value = true;
}

async function showMarked(): Promise<void> {
    if (markedId.value === undefined) return;

    await nextTick();
    cards.value?.querySelector(`[data-account="${markedId.value}"]`)?.scrollIntoView({ block: "nearest" });
    window.setTimeout(() => (markedId.value = undefined), MARK_MILLISECONDS);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-accounts-page>
        <PageHeader :title="title" :count="accounts.length" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <div
                ref="cards"
                class="grid max-w-270 grid-cols-1 gap-3 p-3 sm:grid-cols-[repeat(auto-fill,minmax(300px,1fr))] sm:p-6"
            >
                <template v-for="account in accounts" :key="account.id">
                    <AccountCard :account="account" :is-marked="account.id === markedId" :data-account="account.id" />
                </template>
                <AddAccountCard :action="addAction" :line="addLine" />
            </div>
        </div>
        <template v-if="isAdding">
            <AddAccountDialog
                :add-account="addAccount"
                :account-logins="accountLogins"
                :connected-accounts="connectedAccounts"
                @close="isAdding = false"
            />
        </template>
    </div>
</template>
