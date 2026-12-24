<script setup lang="ts">
import DomainSwitchItem from "./DomainSwitchItem.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * The open domain's own row above its settings.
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
    <div class="pt-2" data-domain-switch>
        <DomainSwitchItem :domain-switch="domainSwitch" />
    </div>
</template>
