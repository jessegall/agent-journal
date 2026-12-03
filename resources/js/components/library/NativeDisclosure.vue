<script setup lang="ts">
const open = defineModel<boolean>("open", { default: false });
function changed(event: Event): void {
    open.value = (event.currentTarget as HTMLDetailsElement).open;
}
</script>

<template>
    <details :open="open" @toggle="changed">
        <summary class="cursor-pointer text-small text-text-2 focus-visible:outline-focus"><slot name="summary" /></summary>
        <slot />
    </details>
</template>
