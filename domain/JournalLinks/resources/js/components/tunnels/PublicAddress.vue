<script setup lang="ts">
import { computed } from "vue";
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { PublicAddressData } from "@generated/types/journallinks";
import { messageTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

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
    <section
        class="flex flex-col gap-3.5 border-b border-border pb-4.5 @2xl/page:flex-row @2xl/page:items-center @2xl/page:gap-6"
        data-public-address
    >
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2.5 text-body text-text-3">
                <StateBadge :label="address.state" :tone="address.tone" role="status" />
                <span data-address-note>{{ note }}</span>
            </div>
            <p
                class="mt-1 flex min-h-8 min-w-0 items-center gap-1.5 text-[20px] leading-7"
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
        <div class="flex flex-none gap-2 *:flex-1 @2xl/page:*:flex-none">
            <template v-for="(action, index) in address.actions" :key="action.label">
                <PageActionButton
                    :action="action"
                    :is-primary="index > 0 || !address.isWorking"
                    size="normal"
                    data-address-action
                />
            </template>
            <template v-if="address.needsSignIn">
                <PrimaryButton data-address-sign-in @click="emit('signIn')">
                    {{ translate("journal-links.frontend.tunnels.sign_in") }}
                </PrimaryButton>
            </template>
        </div>
    </section>
</template>
