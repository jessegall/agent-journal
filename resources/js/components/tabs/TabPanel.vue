<script setup lang="ts">
import { inject } from "vue";
import { tabsKey } from "@components/display/tabs";

// ----------[ Setup ]----------

defineProps<{
    value: string;
    labelledBy?: string;
    scroll?: boolean;
}>();

// ----------[ Composables ]----------

const group = inject(tabsKey);
</script>

<template>
    <div
        v-show="group?.active.value === value"
        :id="group?.panelId(value)"
        :aria-labelledby="labelledBy ?? group?.tabId(value)"
        role="tabpanel"
        tabindex="0"
        class="outline-none focus-visible:outline-2 focus-visible:outline-focus"
        :class="{ 'min-h-0 flex-1 overflow-y-auto': scroll }"
        :scroll-region="scroll ? '' : undefined"
    >
        <slot />
    </div>
</template>
