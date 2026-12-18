<script setup lang="ts">
/**
 * Cards side by side, as many to a row as fit at 220 px or more each, and one to a row on a phone.
 */
</script>

<template>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-2.5" data-card-grid>
        <slot />
    </div>
</template>
