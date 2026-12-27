<script setup lang="ts">
import AddEntry from "@components/form/AddEntry.vue";
import IconButton from "@components/button/IconButton.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Toggle from "@components/form/Toggle.vue";
import { translate } from "@shared/translate";
import type { AddressRequestData, ProfileAccessData, ProfileAddressData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileAddressRequest from "./ProfileAddressRequest.vue";
import ProfileError from "./ProfileError.vue";

/**
 * The addresses a profile's agents may reach besides the web, each with its port and its remove, those its agents
 * requested, the Add of a new one, and whether its agents open addresses themselves; every change saves at once.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        access: ProfileAccessData;
        requests?: readonly AddressRequestData[];
    }>(),
    {
        requests: () => [],
    },
);

const FIELDS = [
    {
        label: translate("profiles.frontend.profile_addresses.address"),
        placeholder: translate("profiles.frontend.profile_addresses.address_placeholder"),
    },
    {
        label: translate("profiles.frontend.profile_addresses.port"),
        placeholder: translate("profiles.frontend.profile_addresses.port_placeholder"),
    },
];

const ADDRESS_WITH_PORT = /^([^:]+):(\d+)$/;

// ----------[ Composables ]----------

const { status, error, save } = useProfileSave("access.addresses");
const { error: permissionError, save: savePermission } = useProfileSave("access.canOpenAddresses");

// ----------[ Methods ]----------

function labelOf(target: ProfileAddressData): string {
    return `${target.address}:${target.port}`;
}

function change(addresses: { address: string; port: number | string }[], done?: () => void): void {
    save({ access: { ...props.access, addresses } }, done);
}

function spread([address = "", port = ""]: string[]): string[] {
    const [, host, number] = ADDRESS_WITH_PORT.exec(address) ?? [];

    return port === "" && host !== undefined && number !== undefined ? [host, number] : [address, port];
}

function add([address = "", port = ""]: string[], close: () => void): void {
    change([...props.access.addresses, { address, port }], close);
}

function remove(position: number): void {
    change(props.access.addresses.filter((_, index) => index !== position));
}

function flipPermission(isOn: boolean): void {
    savePermission({ access: { ...props.access, canOpenAddresses: isOn } });
}
</script>

<template>
    <div class="flex flex-col gap-1" data-profile-addresses>
        <div class="flex min-h-8 items-center gap-2">
            <span class="text-field text-text">{{ translate("profiles.frontend.profile_addresses.title") }}</span>
            <span class="text-small text-text-3 tabular-nums">{{ access.addresses.length }}</span>
            <span class="flex-1" />
            <SaveMark :status="status" />
        </div>
        <ul class="flex flex-col">
            <template v-for="(target, position) in access.addresses" :key="labelOf(target)">
                <li class="flex min-h-8 items-center gap-2 rounded-control px-1 hover:bg-hover" data-profile-address>
                    <code class="min-w-0 flex-1 truncate text-small text-text">{{ target.address }}</code>
                    <code class="text-small text-text-3 tabular-nums">{{ target.port }}</code>
                    <IconButton
                        icon="close"
                        size="sm"
                        :label="translate('profiles.frontend.profile_names.remove', { name: labelOf(target) })"
                        @click="remove(position)"
                    />
                </li>
            </template>
            <template v-for="request in requests" :key="request.id">
                <ProfileAddressRequest :request="request" />
            </template>
        </ul>
        <template v-if="access.addresses.length === 0 && requests.length === 0">
            <p class="text-small text-text-3">{{ translate("profiles.frontend.profile_addresses.none") }}</p>
        </template>
        <AddEntry
            :label="translate('profiles.frontend.profile_addresses.add')"
            :fields="FIELDS"
            :spread="spread"
            @add="add"
        />
        <ProfileError :text="error" />
        <SettingLine :label="translate('profiles.frontend.profile_addresses.can_open')" class="-mx-2">
            <Toggle
                :label="translate('profiles.frontend.profile_addresses.can_open')"
                :model-value="access.canOpenAddresses"
                data-profile-open-addresses
                @update:model-value="flipPermission"
            />
        </SettingLine>
        <ProfileError :text="permissionError" />
    </div>
</template>
