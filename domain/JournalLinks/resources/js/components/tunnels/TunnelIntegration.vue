<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SwitchMark from "@components/form/SwitchMark.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import TextLink from "@components/text/TextLink.vue";
import type { RecordReaderData } from "@generated/types/core";
import type { TunnelIntegrationData } from "@generated/types/journallinks";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";
import AskedActionButton from "./AskedActionButton.vue";
import IntegrationFact from "./IntegrationFact.vue";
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
const isOffAsked = ref(false);

// ----------[ Composables ]----------

const now = useNow();
const { choose } = useHostedActions();

// ----------[ Computed ]----------

const switchLabel = computed(() =>
    translate(props.service.isOn ? "journal-links.frontend.service.on" : "journal-links.frontend.service.off"),
);

const signedIn = computed(() => {
    if (props.service.signedInAt === null) return null;

    return [dayName(props.service.signedInAt, now.value), props.service.signedInBy].filter(Boolean).join(" · ");
});

const kept = computed(() => {
    if (props.service.keptUntil === null) return translate("journal-links.frontend.service.kept");

    const date = dayName(props.service.keptUntil, now.value);

    return translate("journal-links.frontend.service.kept_until", { date });
});

const isKeptShown = computed(
    () => props.service.isSignedIn && (!props.service.isOn || props.service.keptUntil !== null),
);

// ----------[ Methods ]----------

function flip(): void {
    if (props.service.isOn && props.service.offQuestion) isOffAsked.value = true;
    else choose(props.service.switch);
}

function turnOff(): void {
    isOffAsked.value = false;
    choose(props.service.switch);
}
</script>

<template>
    <RecordReader :reader="reader">
        <template #headerActions>
            <BaseButton
                role="switch"
                class="flex min-h-7 items-center gap-2 rounded-full pr-1 pl-2 text-small text-text-2 focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-11"
                :aria-checked="service.isOn"
                :aria-label="service.service.name"
                data-service-switch
                @click="flip"
            >
                {{ switchLabel }}
                <SwitchMark :checked="service.isOn" />
            </BaseButton>
        </template>
        <template #main>
            <div class="@container/page flex flex-col gap-7 px-6 pb-7" data-tunnel-integration>
                <p class="-mb-3 text-field text-text-3">{{ translate("journal-links.frontend.service.role") }}</p>
                <dl class="m-0 text-body">
                    <IntegrationFact :term="translate('journal-links.frontend.service.state')">
                        <StateBadge :label="service.state" :tone="service.tone" role="status" />
                    </IntegrationFact>
                    <template v-if="service.isOn && service.username">
                        <IntegrationFact :term="translate('journal-links.frontend.service.username')">
                            {{ service.username }}
                        </IntegrationFact>
                    </template>
                    <template v-if="service.isOn && service.server">
                        <IntegrationFact :term="translate('journal-links.frontend.service.server')">
                            {{ service.server }}
                        </IntegrationFact>
                    </template>
                    <template v-if="service.isOn && signedIn">
                        <IntegrationFact :term="translate('journal-links.frontend.service.signed_in')">
                            {{ signedIn }}
                        </IntegrationFact>
                    </template>
                    <template v-if="isKeptShown">
                        <IntegrationFact :term="translate('journal-links.frontend.service.sign_in')" data-kept>
                            {{ kept }}
                        </IntegrationFact>
                    </template>
                    <template v-if="service.isOn && service.isSignedIn">
                        <IntegrationFact :term="translate('journal-links.frontend.service.used_by')">
                            <TextLink :href="service.tunnelsHref">
                                {{ translate("journal-links.frontend.shared.tunnels") }}
                            </TextLink>
                        </IntegrationFact>
                    </template>
                </dl>
                <template v-if="service.isOn && service.signOut">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="flex gap-2 *:flex-1 sm:*:flex-none">
                            <SecondaryButton data-sign-in-again @click="isFormOpen = true">
                                {{ translate("journal-links.frontend.service.sign_in_again") }}
                            </SecondaryButton>
                            <AskedActionButton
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
                    :open="isOffAsked"
                    :question="service.offQuestion"
                    @close="isOffAsked = false"
                    @confirm="turnOff"
                />
            </template>
        </template>
    </RecordReader>
</template>
