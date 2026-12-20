<script setup lang="ts">
import { computed } from "vue";
import { pageComponent } from "@/layouts/pageComponents";
import type { PageComponentData } from "@generated/types/core";

/**
 * A component the server names by its owner and its path, such as a panel another domain adds. It takes whatever is given to it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    named: PageComponentData;
}>();

// ----------[ Computed ]----------

const component = computed(() => pageComponent(props.named));
</script>

<template>
    <component :is="component" />
</template>
