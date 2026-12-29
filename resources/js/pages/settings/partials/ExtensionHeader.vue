<script setup lang="ts">
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import type { ExtensionDetailData } from "@/generated/types/core";

/**
 * Whether one extension is on, and its switch, beside its name.
 */

// ----------[ Setup ]----------

defineProps<{
    detail: ExtensionDetailData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="detail.switch">
        <span class="flex flex-none items-center gap-2 text-field text-text-2" data-extension-switch>
            {{ detail.switchWord }}
            <DomainSwitchToggle :domain-switch="detail.switch" />
        </span>
    </template>
</template>
