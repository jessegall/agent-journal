<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { PageLinkData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * A page's views under its header, such as Sequences beside Runs, at the header's own spacing.
 */

// ----------[ Setup ]----------

defineProps<{
    views: PageLinkData[];
}>();
</script>

<template>
    <nav
        class="flex h-9 flex-none items-center gap-4 border-b border-line px-4 text-small"
        :aria-label="translate('core.frontend.list.page_views.views')"
        data-page-views
    >
        <template v-for="view in views" :key="view.label">
            <Link
                :href="view.href"
                :aria-current="view.isCurrent ? 'page' : undefined"
                class="text-text-3 hover:text-text aria-[current=page]:font-medium aria-[current=page]:text-text"
            >
                {{ view.label }}
            </Link>
        </template>
    </nav>
</template>
