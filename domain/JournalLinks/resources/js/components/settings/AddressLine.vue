<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingItem from "@components/display/SettingItem.vue";
import type { AddressSettingsData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import AddressStatus from "./AddressStatus.vue";

/**
 * The address other journals reach this one at, with how it is now: to copy while it works, and to open again once the
 * tunnel stopped.
 */

// ----------[ Setup ]----------

defineProps<{
    block: AddressSettingsData;
    pending: boolean;
}>();

const emit = defineEmits<{
    open: [];
}>();
</script>

<template>
    <SettingItem :title="translate('journal-links.frontend.address.reached')" stacks>
        <div class="flex min-w-0 flex-col gap-1 @2xl/page:items-end">
            <span class="flex max-w-full items-center gap-1">
                <span class="min-w-0 truncate text-field text-text" data-address>{{ block.address }}</span>
                <template v-if="block.state === 'public' || block.state === 'open'">
                    <CopyButton :text="block.address" />
                </template>
            </span>
            <span class="flex items-center gap-2">
                <AddressStatus :state="block.state" :changed-at="block.changedAt" :is-temporary="block.isTemporary" />
                <template v-if="block.state === 'stopped'">
                    <SecondaryButton size="small" :pending data-open-again @click="emit('open')">
                        {{ translate("journal-links.frontend.address.again") }}
                    </SecondaryButton>
                </template>
            </span>
        </div>
    </SettingItem>
</template>
