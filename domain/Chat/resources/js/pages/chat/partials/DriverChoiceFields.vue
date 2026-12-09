<script setup lang="ts">
import SettingItem from "@components/display/SettingItem.vue";
import { Link } from "@inertiajs/vue3";
import Select from "@components/form/Select.vue";
import { accountsPage } from "@shared/sessionStarts";
import type { DriverChoiceState } from "../../../composables/useDriverChoice";

/**
 * The Account, Driver and Model rows a driver switch shows. Only a signed-in account can be picked, another shows as
 * needing sign-in; with none of the driver connected the row says so and links to Accounts. The Driver row shows when
 * more than one driver runs on the chosen account.
 */
defineProps<{ picker: DriverChoiceState }>();
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <SettingItem compact width="long" title="Account" v-slot="{ titleId }">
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
                    >No account is connected.
                    <Link :href="accountsPage.url()" class="underline">Add one on Accounts</Link></span
                >
            </template>
        </SettingItem>
        <template v-if="picker.driverOptions.value.length > 1">
            <SettingItem compact width="long" title="Driver" v-slot="{ titleId }">
                <Select
                    :model-value="picker.family.value"
                    :options="picker.driverOptions.value"
                    :aria-labelledby="titleId"
                    data-driver
                    class="w-full"
                    @update:model-value="(key: string | null) => (picker.driverKey.value = key)"
                />
            </SettingItem>
        </template>
        <SettingItem compact width="long" title="Model" v-slot="{ titleId }">
            <Select
                :model-value="picker.model.value"
                :options="picker.modelOptions.value"
                :aria-labelledby="titleId"
                data-model
                class="flex-1"
                @update:model-value="(chosen: string | null) => (picker.model.value = chosen)"
            />
        </SettingItem>
    </div>
</template>
