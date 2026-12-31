<script setup lang="ts">
import DomainSwitchItem from "./DomainSwitchItem.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * The open domain's own item above its settings.
 */

// ----------[ Setup ]----------

defineProps<{
    domainSwitch: DomainSwitchData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <DomainSwitchItem :domain-switch="domainSwitch" data-domain-switch />
</template>
