<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import PageHeader from "@library/PageHeader";
import SettingGroup from "@library/SettingGroup";
import type { ConnectPage } from "@library/CoreTypes";
import ConnectedProjectsPart from "./ConnectedProjectsPart.vue";

/**
 * Connected projects on its own page: the count of connected folders, Back to the page that opened it, and the same
 * connected projects Settings shows, or why they cannot be read.
 */
defineProps<{ returnAddress: ConnectPage["returnAddress"]; connections: NonNullable<ConnectPage["connections"]> }>();

setLayoutProps({ title: "Connected projects" });
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Connected projects" :count="connections.projects?.bindings.rows.length">
            <template v-if="returnAddress" #actions>
                <Button :href="returnAddress" variant="ghost" size="small">Back</Button>
            </template>
        </PageHeader>
        <div class="px-4 pb-4">
            <template v-if="connections.projects">
                <SettingGroup label="Connected projects"
                    ><ConnectedProjectsPart v-bind="connections.projects"
                /></SettingGroup>
            </template>
            <template v-else
                ><p role="alert">{{ connections.refusal }}</p></template
            >
        </div>
    </div>
</template>
