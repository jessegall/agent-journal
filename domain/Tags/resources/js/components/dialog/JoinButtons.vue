<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { JoinChoiceData } from "@generated/types/tags";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * The buttons under what a join does: the way back, and Join, which opens the tag that stays.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    into: JoinChoiceData;
}>();

const emit = defineEmits<{
    back: [];
}>();

// ----------[ State ]----------

const joining = useForm({});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Methods ]----------

function join(): void {
    joining.post(props.into.joinHref, { onSuccess: close });
}
</script>

<template>
    <GhostButton @click="emit('back')">{{ translate("core.frontend.words.back") }}</GhostButton>
    <DangerButton :pending="joining.processing" data-join-tags @click="join">
        {{ translate("tags.frontend.join.join") }}
    </DangerButton>
</template>
