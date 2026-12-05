<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import { choose } from "@/routes/setups";
import type { AccountsPage } from "@generated/types/setups";
import AddAccountWizard from "../../profiles/components/addAccount/AddAccountWizard.vue";
import type { WizardRequest } from "../../profiles/signIn";
import ResourceItem from "@components/list/ResourceItem.vue";
import SetupItemList from "./partials/SetupItemList.vue";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The step that signs the owner in to an account for the agents: the accounts there are, the add-account wizard over
 * the step, and the way on, which reads Skip for now while no account is there.
 */
const props = defineProps<AccountsPage>();

const request = ref<WizardRequest | null>(null);

function chooseStep(choice: string): void {
    router.post(choose({ run: props.cursor.runId, choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep
        :cursor="cursor"
        :title="title"
        :line="line"
        :action-label="accountItems.length > 0 ? continueLabel : skipLabel"
        @act="chooseStep(continueChoice)"
    >
        <template v-if="accountItems.length > 0">
            <SetupItemList :items="accountItems" :key-of="(account) => account.key" data-setup-accounts>
                <template #default="{ item }"
                    ><div class="px-3 py-2"><ResourceItem :item="item" /></div
                ></template>
            </SetupItemList>
        </template>
        <Button variant="bordered" data-setup-add-account @click="request = { kind: 'new' }">{{ addLabel }}</Button>
        <Button variant="ghost" size="sm" data-setup-back @click="chooseStep(backChoice)">{{ backLabel }}</Button>
        <AddAccountWizard
            :request="request"
            :methods="addForm.methods"
            :attempts="addForm.attempts"
            :rows="addForm.rows"
            account-form-prop="addForm"
            @close="request = null"
        />
    </SetupStep>
</template>
