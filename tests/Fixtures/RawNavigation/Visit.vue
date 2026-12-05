<script setup lang="ts">
function reload() {
    window.location.reload();
}
</script>
<template>
    <span @click="history.replaceState(null, '', '/example')" />
    <a href="https://example.com">Example</a>
</template>
