<script setup lang="ts">
import { computed } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import type { PublicAddressData } from "@generated/types/journallinks";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import ConfirmedActionButton from "./ConfirmedActionButton.vue";

/**
 * The address other journals reach this one at, to copy while it works, with how it is now and what can be done about it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    address: PublicAddressData;
}>();

const emit = defineEmits<{
    signIn: [];
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const since = computed(() =>
    props.address.since === null
        ? null
        : translate("journal-links.frontend.tunnels.since", { time: messageTime(props.address.since, now.value) }),
);

const note = computed(() => [props.address.note, since.value].filter(Boolean).join(" · "));
</script>

<template>
    <SettingsContent data-public-address>
        <div class="flex flex-wrap items-center gap-x-6 gap-y-3.5">
            <div class="min-w-0 flex-1 basis-60">
                <div class="flex flex-wrap items-center gap-x-2.5 text-body text-text-3">
                    <StateBadge :label="address.state" :tone="address.tone" role="status" />
                    <span data-address-note>{{ note }}</span>
                </div>
                <p
                    class="mt-1 mb-0 flex min-h-8 min-w-0 items-center gap-1.5 text-[20px] leading-7"
                    :class="address.isWorking ? 'font-semibold text-text' : 'font-medium text-text-3'"
                >
                    <span class="min-w-0 wrap-anywhere" data-address>
                        {{ address.address ?? translate("journal-links.frontend.tunnels.no_address") }}
                    </span>
                    <template v-if="address.isWorking && address.address">
                        <CopyButton :text="address.address" />
                    </template>
                </p>
            </div>
            <template v-if="address.close || address.open">
                <div class="ml-auto flex flex-none gap-2">
                    <template v-if="address.close">
                        <ConfirmedActionButton
                            :action="address.close"
                            :question="address.closeQuestion"
                            data-address-close
                        />
                    </template>
                    <template v-if="address.open">
                        <PageActionButton :action="address.open" is-primary size="normal" data-address-open />
                    </template>
                    <template v-if="address.needsSignIn">
                        <PrimaryButton data-address-sign-in @click="emit('signIn')">
                            {{ translate("journal-links.frontend.tunnels.sign_in") }}
                        </PrimaryButton>
                    </template>
                </div>
            </template>
        </div>
    </SettingsContent>
</template>
