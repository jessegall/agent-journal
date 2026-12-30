<script setup lang="ts">
import { ref } from "vue";
import { useHostedActions } from "@shared/usePageActions";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import Toggle from "@components/form/Toggle.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * The toggle of a domain: switching it on posts at once, switching it off asks first.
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
    <Toggle :label="domainSwitch.label" :model-value="domainSwitch.isOn" @update:model-value="flip" />
    <AlertDialog
        :open="isAsking"
        :title="domainSwitch.confirmTitle"
        :description="domainSwitch.line"
        initial-focus="[data-domain-switch-cancel]"
        @close="stopAsking"
    >
        <template v-if="domainSwitch.stoppingLines.length">
            <ul class="m-0 list-none px-4 pt-3 text-card text-pretty text-text-2" data-domain-stopping>
                <template v-for="line in domainSwitch.stoppingLines" :key="line">
                    <li>{{ line }}</li>
                </template>
            </ul>
        </template>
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
