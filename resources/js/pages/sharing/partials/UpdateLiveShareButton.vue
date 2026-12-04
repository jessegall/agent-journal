<script setup lang="ts">
import { refreshShareScope } from "@generated/routes/sharing";
import type { SharePreviewData } from "@generated/types/sharing";
import Button from "@components/button/Button.vue";

/**
 * The button that confirms the saved preview as the new members of the record's live share.
 */
defineProps<{
    liveShare: NonNullable<SharePreviewData["liveShare"]>;
    processing: boolean;
}>();
defineEmits<{ confirmTo: [url: string] }>();
</script>

<template>
    <Button type="button" :disabled="processing" @click="$emit('confirmTo', refreshShareScope.url({ share: liveShare.id }))"
        >Update share {{ liveShare.number }}</Button
    >
</template>
