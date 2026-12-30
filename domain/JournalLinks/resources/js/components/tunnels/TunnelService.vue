<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import Icon from "@components/icon/Icon.vue";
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
    <div class="border-b border-line" :data-tunnel-service="service.key">
        <div class="flex min-h-17 items-center gap-3 py-2 @2xl/page:min-h-15">
            <BaseButton
                role="radio"
                class="group/choice -mr-0.5 -ml-1.5 grid size-7 flex-none place-items-center rounded-full focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:-ml-3.5 pointer-coarse:size-11"
                :aria-checked="service.isUsed"
                :aria-label="service.name"
                data-tunnel-pick
                @click="pick"
            >
                <ChoiceMark :is-chosen="service.isUsed" />
            </BaseButton>
            <span
                class="picture-tile grid size-8 flex-none place-items-center rounded-lg bg-chip text-text-2"
                aria-hidden="true"
            >
                <Icon :name="service.icon" :size="16" />
            </span>
            <span class="min-w-0 flex-1 text-body">
                <b class="block font-medium text-text">{{ service.name }}</b>
                <small class="block text-field wrap-anywhere text-text-3">{{ service.line }}</small>
                <template v-if="service.state && !service.isUsed">
                    <small class="block text-field text-text-2" data-tunnel-state>{{ service.state }}</small>
                </template>
                <template v-if="service.opens">
                    <small class="block text-field text-text-2" data-tunnel-opens>{{ service.opens }}</small>
                </template>
                <template v-if="service.caution">
                    <small class="block text-field text-text-2" data-tunnel-caution>{{ service.caution }}</small>
                </template>
            </span>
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
        </div>
        <template v-if="isFormOpen">
            <TunnelSignIn class="pt-1 pb-5.5 @2xl/page:pl-19" :service="service" cancelable @close="emit('close')" />
        </template>
        <template v-if="service.useQuestion">
            <AddressQuestion
                :open="isSwitching"
                :question="service.useQuestion"
                @close="isSwitching = false"
                @confirm="confirm"
            />
        </template>
    </div>
</template>
