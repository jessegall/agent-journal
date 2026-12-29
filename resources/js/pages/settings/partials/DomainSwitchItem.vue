<script setup lang="ts">
import { ref } from "vue";
import { useHostedActions } from "@shared/usePageActions";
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
}>();

// ----------[ State ]----------

const isAsking = ref(false);
const isSending = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function flip(): void {
    if (props.domainSwitch.isOn) {
        isAsking.value = true;

        return;
    }

    send();
}

function switchOff(): void {
    isSending.value = true;

    choose(props.domainSwitch.action, () => {
        isSending.value = false;
        isAsking.value = false;
    });
}

function stopAsking(): void {
    if (!isSending.value) isAsking.value = false;
}

function send(): void {
    choose(props.domainSwitch.action);
}
</script>

<template>
    <SettingItem :title="domainSwitch.label" :hint="domainSwitch.line" start data-domain-switch-row>
        <div class="flex min-h-5 items-center">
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
        <ul v-if="domainSwitch.stoppingLines.length" class="m-0 list-none px-4 pt-3 text-card text-pretty text-text-2" data-domain-stopping>
            <li v-for="line in domainSwitch.stoppingLines" :key="line">{{ line }}</li>
        </ul>
        <template #footer>
            <GhostButton data-domain-switch-cancel :disabled="isSending" @click="stopAsking">
                {{ domainSwitch.cancelLabel }}
            </GhostButton>
            <DangerButton data-domain-switch-confirm :pending="isSending" @click="switchOff">
                {{ domainSwitch.confirmLabel }}
            </DangerButton>
        </template>
    </AlertDialog>
</template>
