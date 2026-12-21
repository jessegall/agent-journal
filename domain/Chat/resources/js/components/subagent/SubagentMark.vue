<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The mark of a subagent, in an outline so it never looks like the agent of a chat.
 */
</script>

<template>
    <span
        class="grid size-4 flex-none place-items-center rounded-[5px] border border-border-3 bg-bg text-text-2"
        aria-hidden="true"
    >
        <Icon name="agents" :size="11" />
    </span>
</template>
