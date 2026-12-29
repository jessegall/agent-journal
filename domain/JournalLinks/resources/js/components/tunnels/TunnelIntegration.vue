<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import Toggle from "@components/form/Toggle.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import type { RecordReaderData } from "@generated/types/core";
import type { TunnelIntegrationData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";
import ConfirmedActionButton from "./ConfirmedActionButton.vue";
import TunnelFacts from "./TunnelFacts.vue";
import TunnelSignIn from "./TunnelSignIn.vue";

/**
 * A service of tunnels among the integrations: its switch, whose sign-in it has, and signing in again or out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reader: RecordReaderData;
    service: TunnelIntegrationData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isFormOpen = ref(false);
const isTurningOff = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const switchLabel = computed(() =>
    translate(props.service.isOn ? "journal-links.frontend.service.on" : "journal-links.frontend.service.off"),
);

// ----------[ Methods ]----------

function flip(): void {
    if (props.service.isOn && props.service.offQuestion) isTurningOff.value = true;
    else choose(props.service.switch);
}

function turnOff(): void {
    isTurningOff.value = false;
    choose(props.service.switch);
}
</script>

<template>
    <RecordReader :reader="reader">
        <template #headerActions>
            <div class="flex items-center gap-2 text-small text-text-2">
                <span>{{ switchLabel }}</span>
                <Toggle
                    :model-value="service.isOn"
                    :label="service.service.name"
                    data-service-switch
                    @update:model-value="flip"
                />
            </div>
        </template>
        <template #main>
            <div class="@container/page flex flex-col gap-7 px-6 pb-7" data-tunnel-integration>
                <p class="-mb-3 text-field text-text-3">{{ translate("journal-links.frontend.service.role") }}</p>
                <TunnelFacts :service="service" />
                <template v-if="service.service.use">
                    <div class="flex gap-2">
                        <ConfirmedActionButton
                            :action="service.service.use"
                            :question="service.service.useQuestion"
                            data-use-tunnel
                        />
                    </div>
                </template>
                <template v-if="service.service.opens">
                    <p class="m-0 text-field text-text-2" data-tunnel-opens>{{ service.service.opens }}</p>
                </template>
                <template v-if="service.service.caution">
                    <p class="m-0 text-field text-text-2" data-tunnel-caution>{{ service.service.caution }}</p>
                </template>
                <template v-if="service.isOn && service.signOut">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="flex gap-2 *:flex-1 sm:*:flex-none">
                            <SecondaryButton data-sign-in-again @click="isFormOpen = true">
                                {{ translate("journal-links.frontend.service.sign_in_again") }}
                            </SecondaryButton>
                            <ConfirmedActionButton
                                :action="service.signOut"
                                :question="service.signOutQuestion"
                                data-sign-out
                            />
                        </div>
                        <span class="text-field text-text-3">{{ service.signOutNote }}</span>
                    </div>
                </template>
                <template v-if="service.isOn && (isFormOpen || !service.isSignedIn)">
                    <TitledSection
                        :title="
                            translate(
                                service.isSignedIn
                                    ? 'journal-links.frontend.service.sign_in_again'
                                    : 'journal-links.frontend.tunnels.sign_in',
                            )
                        "
                    >
                        <TunnelSignIn
                            class="pt-3"
                            :service="service.service"
                            :cancelable="service.isSignedIn"
                            @close="isFormOpen = false"
                        />
                    </TitledSection>
                </template>
            </div>
            <template v-if="service.offQuestion">
                <AddressQuestion
                    :open="isTurningOff"
                    :question="service.offQuestion"
                    @close="isTurningOff = false"
                    @confirm="turnOff"
                />
            </template>
        </template>
    </RecordReader>
</template>
