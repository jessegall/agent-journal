<script setup lang="ts">
import type { ListPageProps } from "@layouts/listPageProps";
import { ref } from "vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import AddAccountDialog from "../../components/addAccount/AddAccountDialog.vue";
import type { AgentsIndexPage } from "@generated/types/agents";

defineOptions({ inheritAttrs: false });
const props = defineProps<ListPageProps<AgentsIndexPage>>();

const isAddingAccount = ref(false);

// The header's Add account action opens the add account dialog.
function openDialog(action: { dialog: string | null }): void {
    if (action.dialog === props.addAccount.dialog) isAddingAccount.value = true;
}
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :page-props="{ ...$attrs }"
        @dialog="openDialog"
    />
    <template v-if="isAddingAccount">
        <AddAccountDialog :dialog="addAccount" :logins="accountLogins" @close="isAddingAccount = false" />
    </template>
</template>
