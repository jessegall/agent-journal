<script setup lang="ts">
/**
 * Every setting the domains declare, with its label and its value.
 */
defineProps<{
    title: string;
    settings: { key: string; label: string; value: string | number | boolean }[];
}>();
</script>

<template>
    <div class="h-full overflow-y-auto p-6">
        <h1 class="mb-4 text-lg font-medium">{{ title }}</h1>
        <dl class="divide-y divide-gray-200">
            <div v-for="setting in settings" :key="setting.key" class="flex justify-between gap-6 py-2">
                <dt>{{ setting.label }}</dt>
                <dd class="text-gray-600">{{ setting.value }}</dd>
            </div>
        </dl>
    </div>
</template>
