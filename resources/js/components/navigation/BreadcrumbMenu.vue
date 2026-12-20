<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { BreadcrumbData } from "@/generated/types/core";

/**
 * The steps in the middle of a long path, behind three dots.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: BreadcrumbData[];
    label: string;
}>();
</script>

<template>
    <Menu :label="label" align="left" data-breadcrumb-menu>
        <template v-for="step in steps" :key="step.href">
            <MenuItem @click="router.visit(step.href)">{{ step.label }}</MenuItem>
        </template>
    </Menu>
</template>
