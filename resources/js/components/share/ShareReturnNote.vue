<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import { shareReturn } from "@/routes/records";
import { forgetShare, waitingShare } from "@shared/shareReturn";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * Leads back to the sharing someone left to set up what it needs, or lets go of it.
 */

// ----------[ State ]----------

const waiting = ref(waitingShare());

// ----------[ Composables ]----------

const { open } = useDialog();

// ----------[ Methods ]----------

function back(): void {
    const share = waiting.value;

    cancel();

    if (share === null) return;

    const address = shareReturn.url({ type: share.type, id: share.id }, { query: { version: share.version } });

    router.visit(address, { onSuccess: () => open(share.reference) });
}

function cancel(): void {
    forgetShare();
    waiting.value = null;
}
</script>

<template>
    <template v-if="waiting">
        <SettingsItem :title="translate('core.frontend.share_return.title')" data-share-return>
            <GhostButton size="small" data-share-return-cancel @click="cancel">
                {{ translate("core.frontend.words.cancel") }}
            </GhostButton>
            <PrimaryButton size="small" data-share-return-back @click="back">
                {{ translate("core.frontend.share_return.back") }}
            </PrimaryButton>
        </SettingsItem>
    </template>
</template>
