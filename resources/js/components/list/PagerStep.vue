<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { VisitOptions } from "@inertiajs/core";

// ----------[ Setup ]----------

const props = defineProps<{
    href?: string;
    only?: string[];
    preserveState?: boolean;
    preserveErrors?: boolean;
}>();

// ----------[ Methods ]----------

function visitOptions(_href: string, options: VisitOptions): VisitOptions {
    return props.preserveErrors ? { ...options, preserveErrors: true } : options;
}
</script>

<template>
    <template v-if="href">
        <Link
            :href="href"
            :only="only"
            :preserve-state="preserveState"
            :visit-options="visitOptions"
            preserve-scroll
            class="text-text-2 hover:underline"
        >
            <slot />
        </Link>
    </template>
    <template v-else>
        <span aria-disabled="true" class="text-text-3"><slot /></span>
    </template>
</template>
