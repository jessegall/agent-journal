<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The shadows of a design system, each on a card.
 */

// ----------[ Setup ]----------

defineProps<{
    shadows: NonNullable<SystemStylesData["shape"]>["shadows"];
}>();
</script>

<template>
    <div>
        <h3 class="m-0 mb-3 text-body font-semibold">
            {{ translate("artifacts.frontend.system.shadows") }}
        </h3>
        <div class="flex flex-wrap gap-6">
            <template v-for="shadow in shadows" :key="shadow.name">
                <p
                    class="m-0 flex h-18 w-33 items-center justify-center rounded-card border border-border-2 bg-raised text-small"
                    :style="{ boxShadow: shadow.value ?? undefined }"
                >
                    {{ shadow.name }}
                </p>
            </template>
        </div>
    </div>
</template>
