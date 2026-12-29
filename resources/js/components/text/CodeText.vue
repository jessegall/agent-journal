<script setup lang="ts">
import { useTemplateRef } from "vue";
import { useCodeScheme } from "@shared/useCodeColors";

/**
 * A text whose code blocks take the colour scheme chosen for all code.
 */

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");

// ----------[ Lifecycle ]----------

useCodeScheme(() => root.value);
</script>

<template>
    <div ref="root" class="relative">
        <slot />
    </div>
</template>
