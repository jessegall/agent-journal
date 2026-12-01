<script setup lang="ts">
import { Link, router, setLayoutProps } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import ConnectedProjects from "@library/ConnectedProjects";
import EmptyState from "@library/EmptyState";
import Input from "@library/Input";
import ListReaderLayout from "@library/ListReaderLayout";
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
    connections: SettingsPage["connections"];
    isSetupRequired: SettingsPage["isSetupRequired"];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: "Settings" });

const chosen = computed(() => props.groups.find((group) => group.key === props.section) ?? props.groups[0] ?? null);

function tunnelState(tunnel: TunnelView): string {
    if (tunnel.address === "") return "Not set up: services cannot connect";

    return tunnel.hasGateway ? `Through a gateway at ${tunnel.address}` : `Fixed address ${tunnel.address}`;
}

function detailOf(group: SettingsGroupView): string {
    return group.isTunnel && props.tunnel ? tunnelState(props.tunnel) : (group.description ?? "");
}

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
    if (group.switchKey !== null) {
        send(save.url(), group, { [group.switchKey]: isOn ? "1" : "0" });

        return;
    }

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
                <ul role="list" data-setting-groups>
                    <template v-for="group in groups" :key="group.key">
                        <li>
                            <ListRow
                                variant="two"
                                opens
                                :selected="group.key === chosen?.key"
                                :data-setting-group="group.key"
                                @click="visit({ section: group.key })"
                            >
                                <template #title>{{ group.label }}</template>
                                <template #subline>{{ detailOf(group) }}</template>
                                <template #trail>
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
                        <template v-if="chosen.isConnections && connections">
                            <SettingRow title="Connected projects" block>
                                <template v-if="connections.refusal">{{ connections.refusal }}</template>
                                <template v-else-if="connections.projects"
                                    ><ConnectedProjects v-bind="connections.projects"
                                /></template>
                            </SettingRow>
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
