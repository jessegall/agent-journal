<script setup lang="ts">
import { ref } from "vue";
import { useHostedActions } from "@/composables/usePageActions";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Chip from "@components/display/Chip.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * A domain's row, named after the domain, with the line on what goes off or comes on with it: switching it on posts at
 * once, switching it off asks first. A domain the journal cannot run without shows Always on in place of a switch.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    domainSwitch: DomainSwitchData;
    marked?: string;
}>();

// ----------[ State ]----------

const isAsking = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function flip(isOn: boolean): void {
    if (isOn) {
        send();

        return;
    }

    isAsking.value = true;
}

function switchOff(): void {
    isAsking.value = false;

    send();
}

function stopAsking(): void {
    isAsking.value = false;
}

function send(): void {
    choose(props.domainSwitch.action);
}
</script>

<template>
    <SettingItem :title="domainSwitch.label" :hint="domainSwitch.line" :marked="marked" start data-domain-switch-row>
        <div class="flex min-h-7.5 items-center">
            <template v-if="domainSwitch.isCore">
                <Chip variant="filled" data-domain-always-on>
                    <Icon name="lock" :size="12" />
                    {{ domainSwitch.alwaysOnLabel }}
                </Chip>
            </template>
            <template v-else>
                <Toggle :label="domainSwitch.label" :model-value="domainSwitch.isOn" @update:model-value="flip" />
            </template>
        </div>
    </SettingItem>
    <AlertDialog
        :open="isAsking"
        :title="domainSwitch.confirmTitle"
        :description="domainSwitch.line"
        initial-focus="[data-domain-switch-cancel]"
        @close="stopAsking"
    >
        <template #mark><Icon name="warning" :size="16" /></template>
        <template #footer>
            <GhostButton data-domain-switch-cancel @click="stopAsking">{{ domainSwitch.cancelLabel }}</GhostButton>
            <DangerButton data-domain-switch-confirm @click="switchOff">{{ domainSwitch.confirmLabel }}</DangerButton>
        </template>
    </AlertDialog>
</template>
