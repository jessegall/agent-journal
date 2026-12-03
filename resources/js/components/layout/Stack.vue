<script setup lang="ts">
defineProps<{ as?: "div" | "section" | "form" | "article" | "ol" | "ul" | "li"; gap?: "none" | "tight" | "normal" | "wide" }>();
</script>

<template>
    <component :is="as ?? 'div'" class="flex flex-col" :class="{ none: '', tight: 'gap-1', normal: 'gap-2', wide: 'gap-3' }[gap ?? 'normal']">
        <slot />
    </component>
</template>
