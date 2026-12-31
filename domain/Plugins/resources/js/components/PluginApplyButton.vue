<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { PluginUpdateFormData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * The button that applies an update, and approves its release first when it still waits for that.
 */

// ----------[ Setup ]----------

defineProps<{
    form: PluginUpdateFormData;
    pending: boolean;
}>();

const emit = defineEmits<{
    apply: [];
}>();
</script>

<template>
    <PrimaryButton :pending="pending" :disabled="!form.isReady" data-plugin-update @click="emit('apply')">
        {{ translate(form.isApproving ? "plugins.frontend.update.approve" : "plugins.frontend.update.apply") }}
    </PrimaryButton>
</template>
