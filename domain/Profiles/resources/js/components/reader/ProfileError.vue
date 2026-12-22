<script setup lang="ts">
import IconText from "@components/text/IconText.vue";

/**
 * Why a change of a profile was refused, under the field it is about; nothing while there is no refusal.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string | null;
}>();
</script>

<template>
    <template v-if="text">
        <p role="alert" class="text-small text-danger" data-profile-error><IconText icon="warn" :text="text" /></p>
    </template>
</template>
