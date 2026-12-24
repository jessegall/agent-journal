<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { openFloatingChat } from "@domain/chat/exports/floatingChat";
import type { DraftAskData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { viewerZone } from "../../timeZones";

/**
 * Leaves the draft to the agent of its chat and opens that chat beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    ask: DraftAskData;
}>();

// ----------[ State ]----------

const form = useForm({ timezone: viewerZone() });

// ----------[ Methods ]----------

function askAgent(): void {
    const { href, inboxId } = props.ask;

    form.post(href, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => openFloatingChat(inboxId),
    });
}
</script>

<template>
    <SecondaryButton size="touch" :pending="form.processing" data-ask-agent @click="askAgent">
        <Icon name="speech" :size="14" />
        {{ translate("automation.frontend.draft.ask") }}
    </SecondaryButton>
</template>
