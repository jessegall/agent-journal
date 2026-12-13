<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import SwitchMark from "./SwitchMark.vue";

/**
 * On or off: a 32 × 20 switch whose 14 px knob keeps 3 px from every edge. A native button with role switch, so Space
 * and Enter flip it; the label goes on aria-label. With a name it sends 1 or 0 under that name in a plain form submit.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    disabled?: boolean;
    name?: string;
}>();

const checked = defineModel<boolean>({ default: false });
</script>

<template>
    <BaseButton
        role="switch"
        :aria-checked="checked"
        :aria-label="label"
        :disabled="disabled"
        class="shrink-0 rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:opacity-45"
        @click="checked = !checked"
    >
        <SwitchMark :checked="checked" />
        <template v-if="name">
            <input type="hidden" :name="name" :value="checked ? '1' : '0'" />
        </template>
    </BaseButton>
</template>
