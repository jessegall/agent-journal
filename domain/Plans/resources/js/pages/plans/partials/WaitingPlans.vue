<script setup lang="ts">
import ComponentView from "@library/ComponentView";
import type { PlansPartialsWaitingPlans } from "@generated/types/plans";

defineProps<{ node: PlansPartialsWaitingPlans }>();
</script>

<template>
    <div class="flex flex-col gap-4 overflow-y-auto p-4">
        <ComponentView :node="node.root" />
    </div>
</template>
