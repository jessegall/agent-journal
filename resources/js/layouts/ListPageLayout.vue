<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

/**
 * A list page: the page's title and items on the left, the chosen record's reader beside them, and the page's empty
 * notice when the list holds nothing. Every text comes from the server.
 */
defineProps<{
    results: {
        items: { key: string; label: string; line: string | null; href: string }[];
        total: number;
        isBlank: boolean;
    };
    frame: { title: string; empty: { title: string; text: string } };
    filters: { listHref: string };
    selectedKey: string | null;
}>();

defineSlots<{ reader?: () => unknown }>();
</script>

<template>
    <div class="flex h-full">
        <section class="flex w-80 shrink-0 flex-col border-r border-gray-200">
            <h1 class="px-4 py-3 text-base font-medium">{{ frame.title }}</h1>
            <p v-if="results.isBlank" class="px-4 py-6 text-gray-500">
                <span class="block font-medium text-gray-700">{{ frame.empty.title }}</span>
                {{ frame.empty.text }}
            </p>
            <nav class="flex-1 overflow-y-auto">
                <Link
                    v-for="item in results.items"
                    :key="item.key"
                    :href="item.href"
                    class="block border-b border-gray-100 px-4 py-2 hover:bg-gray-50"
                    :class="{ 'bg-gray-100': item.key === selectedKey }"
                >
                    <span class="block truncate">{{ item.label }}</span>
                    <span v-if="item.line" class="block truncate text-xs text-gray-500">{{ item.line }}</span>
                </Link>
            </nav>
        </section>
        <section class="min-w-0 flex-1 overflow-hidden">
            <slot name="reader" />
        </section>
    </div>
</template>
