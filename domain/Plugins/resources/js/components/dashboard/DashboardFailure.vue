<script setup lang="ts">
import FoldedSection from "@components/display/FoldedSection.vue";
import { translate } from "@shared/translate";

/**
 * Why the newest try gave no dashboard, such as the words of the program, shut until a user opens it.
 */

// ----------[ Setup ]----------

defineProps<{
    failure: string;
}>();
</script>

<template>
    <FoldedSection :title="translate('core.frontend.words.details')">
        <p class="m-0 px-6 pb-3 text-left text-small text-text-3 wrap-anywhere" data-dashboard-failure>{{ failure }}</p>
    </FoldedSection>
</template>
