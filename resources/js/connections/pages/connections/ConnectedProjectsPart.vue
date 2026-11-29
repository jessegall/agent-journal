<script setup lang="ts">
import type { ConnectProjectWindowData } from '@generated/types/connections';
import ConnectProjectWindow from './ConnectProjectWindow.vue';

/**
 * The Connected projects section of Settings: the connect line with its token, the waiting attempts and each connected
 * folder with its state and Revoke, the same as the Connected projects window shows, drawn inside the section.
 */
// A native part is given its data's fields one by one, so the part takes them as its props and hands them on whole.
const props = defineProps<ConnectProjectWindowData>();
</script>

<template>
    <ConnectProjectWindow :data="props" embedded />
</template>
