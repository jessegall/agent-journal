<script setup lang="ts">
import { inject } from "vue";
import { dialogTitleIdKey } from "@components/display/dialogTitleId";

/**
 * The name of a dialog, which a screen reader reads when the dialog opens. It is cut off after one line, unless it wraps.
 */

// ----------[ Setup ]----------

defineProps<{
    wraps?: boolean;
}>();

// ----------[ Composables ]----------

const id = inject(dialogTitleIdKey, undefined);
</script>

<template>
    <h2
        :id="id"
        class="m-0 min-w-0 text-title leading-[1.4] font-semibold text-text"
        :class="wraps ? 'wrap-anywhere' : 'truncate'"
    >
        <slot />
    </h2>
</template>
