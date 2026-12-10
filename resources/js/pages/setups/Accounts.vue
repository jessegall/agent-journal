<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { usePanelVisit } from "@shared/usePanelVisit";
import Button from "@components/button/Button.vue";
import type { AccountsPage } from "@generated/types/setups";
import AddAccountWizard from "@components/addAccount/AddAccountWizard.vue";
import type { WizardRequest } from "@components/addAccount/signIn";
import MarkedResourceItem from "@components/list/MarkedResourceItem.vue";
import ActionCard from "@components/list/ActionCard.vue";
import BoxedList from "@components/list/BoxedList.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { chooseSetupStep } from "@components/setups/setupChoice";
import StepNote from "./partials/StepNote.vue";
import WizardOpening from "./partials/WizardOpening.vue";

/**
 * The step that signs the owner in to an account for the agents: the accounts there are, the add-account wizard over
 * the step, a note for each project that runs on the owner's machine, and the way on, which reads Skip for now while
 * no account is there.
 */
const props = defineProps<AccountsPage>();

const request = ref<WizardRequest | null>(null);
const hasAccounts = computed(() => props.accountItems.length > 0);

// The wizard's methods, attempts and records are read together when it opens and cleared when it closes.
const account = usePanelVisit(["addMethods", "addAttempts", "addRecords"]);

watch(request, (asked) => {
    if (asked === null) {
        account.close();

        return;
    }

    if (account.state.value === "closed") {
        account.open();
    }
});

const wizard = computed(() => {
    const { addMethods, addAttempts, addRecords } = props;

    if (account.state.value !== "shown" || !addMethods || !addAttempts || !addRecords) {
        return null;
    }

    return { methods: addMethods, attempts: addAttempts, records: addRecords };
});
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout">
        <template v-if="hasAccounts">
            <BoxedList :items="accountItems" :key-of="(account) => account.key" data-setup-accounts>
                <template #default="{ item }"><MarkedResourceItem :item="item" /></template>
            </BoxedList>
        </template>
        <template v-else>
            <nav class="flex flex-col gap-2.5" :aria-label="layout.title" data-setup-drivers>
                <template v-for="choice in driverChoices" :key="choice.driver">
                    <ActionCard
                        :title="choice.title"
                        :line="choice.line"
                        :data-setup-driver="choice.driver"
                        @click="request = { kind: 'driver', driver: choice.driver }"
                    >
                        <template #mark><DriverIcon :driver="choice.driver" :size="18" /></template>
                    </ActionCard>
                </template>
            </nav>
            <template v-for="note in projectNotes" :key="note">
                <StepNote data-setup-note>{{ note }}</StepNote>
            </template>
        </template>
        <template #actions>
            <template v-if="hasAccounts">
                <Button variant="ghost" data-setup-add-account @click="request = { kind: 'new' }">{{
                    anotherLabel
                }}</Button>
            </template>
            <template v-else>
                <Button variant="ghost" data-setup-skip @click="chooseSetupStep(cursor, continueChoice)">{{
                    skipLabel
                }}</Button>
            </template>
        </template>
        <template v-if="wizard !== null">
            <AddAccountWizard
                :request="request"
                :methods="wizard.methods"
                :attempts="wizard.attempts"
                :records="wizard.records"
                account-form-key="addAttempts"
                @close="request = null"
            />
        </template>
        <template v-else-if="request !== null">
            <WizardOpening :state="account.state.value" @retry="account.retry" @close="request = null" />
        </template>
    </SetupStepPageLayout>
</template>
