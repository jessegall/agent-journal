<script setup lang="ts">
import { computed } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import TextLink from "@components/text/TextLink.vue";
import type { TunnelIntegrationData } from "@generated/types/journallinks";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import IntegrationFact from "./IntegrationFact.vue";

/**
 * How a service of tunnels is now, whose sign-in it has, and until when it keeps that while nothing uses it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    service: TunnelIntegrationData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const signedIn = computed(() => {
    if (props.service.signedInAt === null) return null;

    return [dayName(props.service.signedInAt, now.value), props.service.signedInBy, props.service.signedInFrom]
        .filter(Boolean)
        .join(" · ");
});

const kept = computed(() => {
    if (props.service.keptUntil === null) return translate("journal-links.frontend.service.kept");

    const date = dayName(props.service.keptUntil, now.value);

    return translate("journal-links.frontend.service.kept_until", { date });
});

const isKeptShown = computed(
    () => props.service.isSignedIn && (!props.service.isOn || props.service.keptUntil !== null),
);
</script>

<template>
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
</template>
