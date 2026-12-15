<script setup lang="ts">
import { provideActionScope } from "@/composables/usePageActions";
import type { CreationFormData } from "@/generated/types/core";

/**
 * Offers the forms to the actions inside it, so an action there opens its form as a dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    forms: CreationFormData[];
}>();

// ----------[ Lifecycle ]----------

provideActionScope({ forms: () => props.forms });
</script>

<template>
    <slot />
</template>
