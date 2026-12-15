<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * The open domain's switch with the line on what goes off or comes on with it: switching it on posts at once, switching
 * it off asks first. A domain the journal cannot run without has no switch and says it is always on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    domainSwitch: DomainSwitchData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isAsking = ref(false);

// ----------[ Methods ]----------

function flip(isOn: boolean): void {
    if (isOn) {
        send(true);

        return;
    }

    isAsking.value = true;
}

function switchOff(): void {
    isAsking.value = false;

    send(false);
}

function stopAsking(): void {
    isAsking.value = false;
}

function send(isOn: boolean): void {
    router.post(props.domainSwitch.href, { isOn, notice: props.domainSwitch.notice }, { preserveScroll: true });
}
</script>

<template>
    <div class="px-5.5 pt-4.5" data-domain-switch>
        <div class="overflow-hidden rounded-card border border-line">
            <SettingItem :title="domainSwitch.label" :hint="domainSwitch.line" start>
                <template v-if="!domainSwitch.isCore">
                    <Toggle :label="domainSwitch.label" :model-value="domainSwitch.isOn" @update:model-value="flip" />
                </template>
            </SettingItem>
        </div>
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
                <DangerButton data-domain-switch-confirm @click="switchOff">
                    {{ domainSwitch.confirmLabel }}
                </DangerButton>
            </template>
        </AlertDialog>
    </div>
</template>
