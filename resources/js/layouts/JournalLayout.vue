<script setup lang="ts">
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

/**
 * The journal's frame: the side menu of its pages, as the server sends it, beside the page.
 */
const page = usePage<{ navigation: App.Http.Data.NavigationLinkData[] }>();
const links = computed(() => page.props.navigation);
const currentPath = computed(() => page.url.split("?")[0]);

function isCurrent(href: string): boolean {
    return currentPath.value.startsWith(new URL(href).pathname);
}
</script>

<template>
    <div class="flex h-screen bg-white text-sm text-gray-900">
        <nav class="flex w-48 shrink-0 flex-col gap-0.5 overflow-y-auto border-r border-gray-200 bg-gray-50 p-3">
            <Link
                v-for="link in links"
                :key="link.href"
                :href="link.href"
                class="rounded px-2 py-1.5 hover:bg-gray-200"
                :class="{ 'bg-gray-200 font-medium': isCurrent(link.href) }"
            >
                {{ link.label }}
            </Link>
        </nav>
        <main class="min-w-0 flex-1 overflow-hidden">
            <slot />
        </main>
    </div>
</template>
