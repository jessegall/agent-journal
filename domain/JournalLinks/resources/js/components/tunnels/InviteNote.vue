<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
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
        <div
            class="flex min-h-13 flex-wrap items-center gap-3 rounded-lg border border-border-2 bg-raised py-2 pr-2.5 pl-3.5 text-body"
            data-invite-note
        >
            <Icon name="userplus" :size="16" class="text-text-3" />
            <div class="min-w-0 flex-1">
                <b class="block font-medium text-text">
                    {{ translate("journal-links.frontend.tunnels.back.title") }}
                </b>
                <small class="block text-field text-text-3">{{ line }}</small>
            </div>
            <template v-if="isReady">
                <PrimaryButton :href="HREF" class="max-sm:w-full" data-back-to-chat @click="forgetInvite">
                    {{ translate("journal-links.frontend.tunnels.back") }}
                </PrimaryButton>
            </template>
        </div>
    </template>
</template>
