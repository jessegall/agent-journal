<script setup lang="ts">
import { useStepFooter } from "@shared/stepFooter";

/**
 * The buttons of a step: below the step on a page, and in the one footer of a dialog of steps.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { isInDialog, element, isShown } = useStepFooter();
</script>

<template>
    <template v-if="isShown">
        <Teleport :to="element" :disabled="!isInDialog">
            <div class="flex items-center gap-2" v-bind="$attrs"><slot /></div>
        </Teleport>
    </template>
</template>
