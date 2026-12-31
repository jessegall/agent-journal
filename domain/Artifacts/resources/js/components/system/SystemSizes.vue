<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The sizes of a design system by their names, folded until asked for.
 */

// ----------[ Setup ]----------

defineProps<{
    sizes: NonNullable<SystemStylesData["shape"]>["sizes"];
}>();
</script>

<template>
    <details class="border-t border-line pt-3.5">
        <summary class="cursor-pointer font-semibold">
            {{ translate("artifacts.frontend.system.sizes") }}
            <span class="font-normal text-text-3">{{ sizes.length }}</span>
        </summary>
        <ul class="mt-2">
            <template v-for="size in sizes" :key="size.name">
                <li class="flex min-h-8 gap-3 border-t border-border-inner py-1">
                    <span class="flex-1">{{ size.name }}</span>
                    <span class="font-mono text-meta text-text-3">{{ size.value }}</span>
                </li>
            </template>
        </ul>
    </details>
</template>
