<script setup lang="ts">
import SettingRow from "@components/display/SettingRow.vue";
import { Link } from "@inertiajs/vue3";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import Select from "@components/form/Select.vue";
import { accountsPage } from "@shared/sessionStarts";
import type { DriverChoiceState } from "../../../composables/useDriverChoice";

/**
 * The Driver, Account and Model rows a new chat and a driver switch share. Only a signed-in account can be picked,
 * another shows as needing sign-in; with none of the driver connected the row says so and links to Accounts.
 */
defineProps<{ picker: DriverChoiceState }>();
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <SettingRow compact width="long" title="Driver">
            <SegmentedControl
                :model-value="picker.family.value ?? ''"
                label="Driver"
                :items="picker.driverOptions.value"
                data-driver
                @update:model-value="(family: string) => (picker.family.value = family)"
            />
        </SettingRow>
        <SettingRow compact width="long" title="Account" v-slot="{ titleId }">
            <template v-if="picker.signedIn.value.length > 0">
                <Select
                    :model-value="picker.accountId.value"
                    :options="picker.accountOptions.value"
                    :aria-labelledby="titleId"
                    data-account
                    class="w-full"
                    @update:model-value="(id: string | null) => (picker.accountId.value = id)"
                />
            </template>
            <template v-else>
                <span class="text-small text-text-2" data-no-account
                    >No {{ picker.driverLabel.value }} account is connected.
                    <Link :href="accountsPage.url()" class="underline">Add one on Accounts</Link></span
                >
            </template>
        </SettingRow>
        <SettingRow compact width="long" title="Model" v-slot="{ titleId }">
            <Select
                :model-value="picker.model.value"
                :options="picker.modelOptions.value"
                :aria-labelledby="titleId"
                data-model
                class="flex-1"
                @update:model-value="(chosen: string | null) => (picker.model.value = chosen)"
            />
        </SettingRow>
    </div>
</template>
