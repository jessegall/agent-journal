<script setup lang="ts">
import DomainSwitchItem from "./DomainSwitchItem.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * The open domain's own row above its settings, in a framed block of its own.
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
    <div class="max-w-190 px-4 @2xl/page:px-8 pt-6" data-domain-switch>
        <div class="border-t border-line">
            <DomainSwitchItem :domain-switch="domainSwitch" />
        </div>
    </div>
</template>
