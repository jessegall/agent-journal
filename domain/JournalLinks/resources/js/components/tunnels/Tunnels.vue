<script setup lang="ts">
import { computed, ref } from "vue";
import type { TunnelsData } from "@generated/types/journallinks";
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import ShareReturnNote from "@components/share/ShareReturnNote.vue";
import { translate } from "@shared/translate";
import AddressUse from "./AddressUse.vue";
import InviteNote from "./InviteNote.vue";
import NoService from "./NoService.vue";
import PublicAddress from "./PublicAddress.vue";
import TunnelService from "./TunnelService.vue";

/**
 * The address other journals reach this one at, the services that can give it one with their sign-in in place, and what
 * uses the address.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tunnels: TunnelsData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const openService = ref<string | null>(null);

// ----------[ Computed ]----------

const usedService = computed(() => props.tunnels.services.find((service) => service.isUsed));

// ----------[ Methods ]----------

function signInAgain(): void {
    openService.value = usedService.value?.key ?? null;
}
</script>

<template>
    <div data-tunnels>
        <InviteNote :is-ready="tunnels.address.isWorking" />
        <ShareReturnNote />
        <PublicAddress :address="tunnels.address" @sign-in="signInAgain" />
        <template v-if="tunnels.services.length > 0">
            <SettingsSection :title="translate('journal-links.frontend.tunnels.service')">
                <template v-if="tunnels.disabled.length > 0" #actions>
                    <template v-for="link in tunnels.disabled" :key="link.label">
                        <PageActionButton :action="link" data-tunnel-off />
                    </template>
                </template>
                <div role="radiogroup" :aria-label="translate('journal-links.frontend.tunnels.service')">
                    <template v-for="service in tunnels.services" :key="service.key">
                        <TunnelService
                            :service="service"
                            :is-form-open="openService === service.key"
                            @open="openService = service.key"
                            @close="openService = null"
                        />
                    </template>
                </div>
            </SettingsSection>
        </template>
        <template v-else-if="tunnels.offers.length > 0">
            <SettingsSection :title="translate('journal-links.frontend.tunnels.service')">
                <NoService :offers="tunnels.offers" />
            </SettingsSection>
        </template>
        <SettingsSection :title="translate('journal-links.frontend.tunnels.uses')">
            <template v-for="use in tunnels.uses" :key="use.name">
                <AddressUse :use="use" />
            </template>
        </SettingsSection>
    </div>
</template>
