<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import IconTile from "@components/icon/IconTile.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { TunnelServiceData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";
import ConfirmedActionButton from "./ConfirmedActionButton.vue";
import TunnelSignIn from "./TunnelSignIn.vue";

/**
 * A service that can lead an address to this journal: whose sign-in it has, choosing it in place of the one in use, and
 * its form in place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    service: TunnelServiceData;
    isFormOpen: boolean;
}>();

const emit = defineEmits<{
    open: [];
    close: [];
}>();

// ----------[ State ]----------

const isSwitching = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const isSignInOffered = computed(() => props.service.canSignIn && !props.isFormOpen);

// ----------[ Methods ]----------

function pick(): void {
    if (props.service.isUsed) return;
    if (!props.service.use) return emit("open");
    if (props.service.useQuestion) return void (isSwitching.value = true);

    choose(props.service.use);
}

function confirm(): void {
    isSwitching.value = false;

    if (props.service.use) choose(props.service.use);
}
</script>

<template>
    <SettingsItem :title="service.name" :line="service.line" :data-tunnel-service="service.key">
        <template #lead>
            <BaseButton
                role="radio"
                class="group/choice relative -mr-2 grid size-4 flex-none place-items-center rounded-full after:absolute after:-inset-1.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus pointer-coarse:after:-inset-3.5"
                :aria-checked="service.isUsed"
                :aria-label="service.name"
                data-tunnel-pick
                @click="pick"
            >
                <ChoiceMark :is-chosen="service.isUsed" />
            </BaseButton>
            <IconTile :icon="service.icon" aria-hidden="true" />
        </template>
        <template #under>
            <template v-if="service.state && !service.isUsed">
                <p class="m-0 text-field text-text-2" data-tunnel-state>{{ service.state }}</p>
            </template>
            <template v-if="service.opens">
                <p class="m-0 text-field text-text-2" data-tunnel-opens>{{ service.opens }}</p>
            </template>
            <template v-if="service.caution">
                <p class="m-0 text-field text-text-2" data-tunnel-caution>{{ service.caution }}</p>
            </template>
        </template>
        <template v-if="service.isOpen && !service.canSignIn && !service.use">
            <span class="flex-none text-body font-medium text-text-2">
                {{ translate("journal-links.frontend.tunnels.in_use") }}
            </span>
        </template>
        <template v-else-if="service.use">
            <ConfirmedActionButton :action="service.use" :question="service.useQuestion" data-tunnel-use />
        </template>
        <template v-if="isSignInOffered">
            <SecondaryButton data-tunnel-sign-in @click="emit('open')">
                {{ translate("journal-links.frontend.tunnels.sign_in") }}
            </SecondaryButton>
        </template>
        <template #below>
            <template v-if="isFormOpen">
                <TunnelSignIn class="pt-1 pb-5" :service="service" cancelable @close="emit('close')" />
            </template>
            <template v-if="service.useQuestion">
                <AddressQuestion
                    :open="isSwitching"
                    :question="service.useQuestion"
                    @close="isSwitching = false"
                    @confirm="confirm"
                />
            </template>
        </template>
    </SettingsItem>
</template>
