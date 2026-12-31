<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A piece of code that breaks a rule, or that keeps it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    isRight?: boolean;
}>();
</script>

<template>
    <figure class="m-0 min-w-0 rounded-field border border-line" data-finding-example>
        <figcaption class="flex items-center gap-1.75 px-3 pt-2.5 pb-2 text-small text-text-3">
            <Icon :name="isRight ? 'tick' : 'close'" :size="12" />
            {{ title }}
        </figcaption>
        <slot />
    </figure>
</template>
