<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import { translate } from "@shared/translate";
import { forgetInvite, waitingInvite } from "../../composables/waitingInvite";

/**
 * Leads back to the chat someone was inviting from when the journal had no address yet, once it has one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    isReady: boolean;
}>();

const HREF = waitingInvite();

// ----------[ Computed ]----------

const line = computed(() =>
    translate(
        props.isReady ? "journal-links.frontend.tunnels.back.ready" : "journal-links.frontend.tunnels.back.waits",
    ),
);
</script>

<template>
    <template v-if="HREF">
        <SettingsItem :title="translate('journal-links.frontend.tunnels.back.title')" :line="line" data-invite-note>
            <template #lead><Icon name="userplus" :size="16" class="text-text-3" /></template>
            <template v-if="isReady" #default>
                <PrimaryButton size="small" :href="HREF" data-back-to-chat @click="forgetInvite">
                    {{ translate("journal-links.frontend.tunnels.back") }}
                </PrimaryButton>
            </template>
        </SettingsItem>
    </template>
</template>
