<script setup lang="ts">
/**
 * On or off: a 32 × 20 switch whose 14 px knob keeps 3 px from every edge. A native button with role switch, so Space
 * and Enter flip it; the label goes on aria-label. With a name it sends 1 or 0 under that name in a plain form submit.
 */
defineProps<{ label: string; disabled?: boolean; name?: string }>();
const checked = defineModel<boolean>({ default: false });
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="checked"
        :aria-label="label"
        :disabled="disabled"
        class="relative h-5 w-8 shrink-0 rounded-[10px] transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:opacity-45"
        :class="checked ? 'bg-brand' : 'bg-border-3'"
        @click="checked = !checked"
    >
        <span
            aria-hidden="true"
            class="absolute top-[3px] left-[3px] size-3.5 rounded-full transition-[translate] duration-(--duration-hover)"
            :class="checked ? 'translate-x-3 bg-on-brand' : 'bg-bg'"
        />
        <template v-if="name !== undefined">
            <input type="hidden" :name="name" :value="checked ? '1' : '0'" />
        </template>
    </button>
</template>
