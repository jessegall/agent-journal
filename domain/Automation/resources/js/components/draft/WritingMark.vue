<script setup lang="ts">
import { translate } from "@shared/translate";

/**
 * Says that an agent fills in these values now.
 */
</script>

<template>
    <span class="px-2 text-small pointer-coarse:text-body" role="status" data-writing>
        <span class="text-shimmer">{{ translate("automation.frontend.draft.writing") }}</span>
    </span>
</template>
