<script setup lang="ts">
import type { ConnectProjectWindowData } from "@generated/types/connections";
import { computed } from "vue";
import ConnectedProjects from "./partials/ConnectedProjects.vue";

/**
 * Connected projects, on its own page and in its Settings group: the connect line with its token, the waiting
 * attempts and each connected folder with its state and Revoke.
 */
const props = defineProps<ConnectProjectWindowData>();
// A new object per answer, as the window's data prop was.
const data = computed(() => ({ ...props }));
</script>

<template>
    <ConnectedProjects :data="data" />
</template>
