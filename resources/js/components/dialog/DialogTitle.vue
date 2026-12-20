<script setup lang="ts">
import { inject } from "vue";
import { dialogTitleIdKey } from "@components/display/dialogTitleId";

/**
 * The name of a dialog on one line, which a screen reader reads when the dialog opens.
 */

// ----------[ Composables ]----------

const id = inject(dialogTitleIdKey, undefined);
</script>

<template>
    <h2 :id="id" class="m-0 min-w-0 truncate text-empty font-semibold text-text">
        <slot />
    </h2>
</template>
