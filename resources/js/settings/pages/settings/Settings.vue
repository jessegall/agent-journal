<script setup lang="ts">
import { Link, router, setLayoutProps } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Input from "@library/Input";
import ListReaderLayout from "@library/ListReaderLayout";
import GroupLabel from "@library/GroupLabel";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import Select from "@library/Select";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import StateBadge from "@library/StateBadge";
import Toggle from "@library/Toggle";
import { useListQuery } from "@library/useListQuery";
import GatewayConfigureForm from "@domain/sharing/exports/GatewayConfigureForm";
import {
    reset,
    save,
    settings as settingsRoute,
    switchMethod,
    tunnelStart,
    tunnelStop,
} from "@generated/routes/settings";
import type { SettingRowView, SettingsGroupView, SettingsPage, TunnelView } from "@library/CoreTypes";

/**
 * Settings as a list and a reader: each group a row, On or Off for a switched one, and the chosen group's settings
 * beside it, its switch at its top. A setting is saved as it changes.
 */
const props = defineProps<{
    section: SettingsPage["section"];
    integrationsUrl: SettingsPage["integrationsUrl"];
    groups: NonNullable<SettingsPage["groups"]>;
    tunnel: SettingsPage["tunnel"];
    isSetupRequired: SettingsPage["isSetupRequired"];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: "Settings" });

const chosen = computed(() => props.groups.find((group) => group.key === props.section) ?? props.groups[0] ?? null);

// The journal's name is the row the design shows under General.
const NAME_SETTING = "display_name";

function tunnelState(tunnel: TunnelView): string {
    if (tunnel.address === "") return "Services cannot connect yet";

    return tunnel.address.replace(/^https:\/\//, "");
}

/**
 * The line under a group of this journal: the tunnel's address or that there is none, the journal's name under the
 * group that names it, else the group's own line. A domain shows only whether it is on.
 */
function detailOf(group: SettingsGroupView): string {
    if (group.isTunnel && props.tunnel) return tunnelState(props.tunnel);

    return group.rows.find((row) => row.key === NAME_SETTING)?.text ?? group.description ?? "";
}

const sections = computed(() => [
    { label: "This journal", groups: props.groups.filter((group) => !group.isSwitched) },
    { label: "Domains", groups: props.groups.filter((group) => group.isSwitched) },
]);

function send(url: string, group: SettingsGroupView, values: Record<string, string>): void {
    router.post(
        url,
        { owner: group.owner, group: group.key, revision: group.revision, ...values },
        { preserveScroll: true, preserveState: true },
    );
}

function saveSetting(group: SettingsGroupView, row: SettingRowView, value: string): void {
    if (value !== row.text) send(save.url(), group, { [row.key]: value });
}

function switchGroup(group: SettingsGroupView, isOn: boolean): void {
    send(switchMethod.url(), group, { enabled: isOn ? "1" : "0" });
}
</script>

<template>
    <ListReaderLayout
        :narrow-shows="section ? 'reader' : 'list'"
        :back="{ href: settingsRoute.url(), label: 'Settings' }"
        reader-width="settings"
    >
        <template #top>
            <PageHeader title="Settings" />
        </template>
        <template #list>
            <template v-if="isSetupRequired">
                <EmptyState title="Settings are being set up" icon="settings" data-settings-setup />
            </template>
            <template v-else-if="groups.length === 0">
                <EmptyState title="No settings" text="Nothing this journal runs declares a setting." icon="settings" />
            </template>
            <template v-else>
                <template v-for="part in sections" :key="part.label">
                    <template v-if="part.groups.length > 0">
                        <GroupLabel class="px-3 pt-3 pb-1">{{ part.label }}</GroupLabel>
                    </template>
                <ul role="list" data-setting-groups>
                    <template v-for="group in part.groups" :key="group.key">
                        <li>
                            <ListRow
                                :variant="group.isSwitched ? 'single' : 'two'"
                                opens
                                :selected="group.key === chosen?.key"
                                :data-setting-group="group.key"
                                @click="visit({ section: group.key })"
                            >
                                <template #title>{{ group.label }}</template>
                                <template v-if="!group.isSwitched" #subline>{{ detailOf(group) }}</template>
                                <template #trail>
                                    <template v-if="group.isTunnel && tunnel">
                                        <StateBadge
                                            :label="tunnel.address === '' ? 'Not set up' : 'Up'"
                                            :tone="tunnel.address === '' ? 'quiet' : 'good'"
                                        />
                                    </template>
                                    <template v-if="group.isSwitched">
                                        <StateBadge
                                            :label="group.isOn ? 'On' : 'Off'"
                                            :tone="group.isOn ? 'good' : 'quiet'"
                                        />
                                    </template>
                                </template>
                            </ListRow>
                        </li>
                    </template>
                </ul>
                </template>
            </template>
        </template>
        <template #reader>
            <template v-if="integrationsUrl">
                <div class="px-4 pt-3">
                    <Link :href="integrationsUrl" class="text-small text-text-2">Back to Integrations</Link>
                </div>
            </template>
            <template v-if="chosen">
                <section class="space-y-3 p-4" :data-setting-reader="chosen.key">
                    <header class="flex items-start gap-3">
                        <div class="flex-1">
                            <h2 class="text-title font-semibold">{{ chosen.label }}</h2>
                            <template v-if="chosen.description"
                                ><p class="text-text-2">{{ chosen.description }}</p></template
                            >
                        </div>
                        <template v-if="chosen.isSwitched">
                            <Toggle
                                :model-value="chosen.isOn"
                                :label="chosen.label"
                                @update:model-value="(isOn: boolean) => switchGroup(chosen!, isOn)"
                            />
                        </template>
                    </header>
                    <SettingGroup :label="chosen.label">
                        <template v-for="row in chosen.rows" :key="row.key">
                            <SettingRow :title="row.label" :hint="row.description ?? undefined" :data-setting="row.key">
                                <template v-if="!row.isEditable || row.text === null">
                                    <span class="text-text-2">{{ row.text ?? "Not shown" }}</span>
                                </template>
                                <template v-else-if="row.editor === 'toggle'">
                                    <Toggle
                                        :model-value="row.text === '1'"
                                        :label="row.label"
                                        @update:model-value="
                                            (isOn: boolean) => saveSetting(chosen!, row, isOn ? '1' : '0')
                                        "
                                    />
                                </template>
                                <template v-else-if="row.editor === 'choice'">
                                    <Select
                                        :model-value="row.text"
                                        :options="row.options.map((option) => ({ value: option, label: option }))"
                                        @update:model-value="
                                            (value: string | null) => saveSetting(chosen!, row, value ?? '')
                                        "
                                    />
                                </template>
                                <template v-else>
                                    <Input
                                        :model-value="row.text"
                                        :aria-label="row.label"
                                        @change="
                                            (event: Event) =>
                                                saveSetting(chosen!, row, (event.target as HTMLInputElement).value)
                                        "
                                    />
                                </template>
                            </SettingRow>
                        </template>
                        <template v-if="chosen.isTunnel">
                            <template v-if="tunnel"
                                ><SettingRow title="State">{{ tunnelState(tunnel) }}</SettingRow></template
                            >
                            <template v-if="tunnel?.hasGateway">
                                <SettingRow
                                    :title="tunnel.isGatewayRunning ? 'Up' : 'Down'"
                                    :hint="
                                        tunnel.isGatewayRunning
                                            ? 'The gateway is open; services can return here.'
                                            : 'The gateway opens on Start, or when a Connect needs it.'
                                    "
                                >
                                    <Button
                                        size="small"
                                        @click="
                                            send(
                                                tunnel.isGatewayRunning ? tunnelStop.url() : tunnelStart.url(),
                                                chosen!,
                                                {},
                                            )
                                        "
                                    >
                                        {{ tunnel.isGatewayRunning ? "Stop the tunnel" : "Start the tunnel" }}
                                    </Button>
                                </SettingRow>
                            </template>
                            <template v-if="tunnel">
                                <SettingRow
                                    title="Gateway"
                                    hint="The gateway that opens the tunnel and its secrets, such as Tunler's master password. A secret is kept and never shown again."
                                    block
                                    data-tunnel-gateway
                                >
                                    <GatewayConfigureForm :gateway-keys="tunnel.gatewayKeys" />
                                </SettingRow>
                            </template>
                        </template>
                    </SettingGroup>
                    <template v-if="chosen.rows.some((row) => row.isChanged)">
                        <Button size="small" variant="ghost" data-setting-reset @click="send(reset.url(), chosen!, {})"
                            >Reset to defaults</Button
                        >
                    </template>
                </section>
            </template>
        </template>
    </ListReaderLayout>
</template>
