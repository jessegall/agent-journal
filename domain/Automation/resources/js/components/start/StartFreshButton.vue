<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { AutomationStartData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useStartPlace } from "../../composables/useStartPlace";
import { startDraft } from "../../openAutomation";

/**
 * Opens a draft with nothing of an example in it, in the chosen chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    start: AutomationStartData;
}>();

// ----------[ Composables ]----------

const { place } = useStartPlace(() => props.start.places);

// ----------[ Methods ]----------

function startFresh(): void {
    if (place.value) startDraft({ place: place.value.place, createHref: props.start.createHref });
}
</script>

<template>
    <SecondaryButton size="touch" :disabled="!place" data-start-fresh @click="startFresh">
        {{ translate("automation.frontend.start.fresh") }}
    </SecondaryButton>
</template>
