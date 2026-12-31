<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The spaces of a design system, each as wide as it is.
 */

// ----------[ Setup ]----------

defineProps<{
    spaces: NonNullable<SystemStylesData["shape"]>["spaces"];
}>();
</script>

<template>
    <div>
        <h3 class="m-0 mb-3 text-body font-semibold">
            {{ translate("artifacts.frontend.system.spaces") }}
        </h3>
        <div class="flex flex-wrap items-end gap-5">
            <template v-for="space in spaces" :key="space.name">
                <p class="m-0 text-small text-text-3">
                    <i
                        class="mb-2 block h-14 rounded-badge bg-text-3"
                        :style="{ width: space.value ?? undefined }"
                    />
                    {{ space.value }}
                </p>
            </template>
        </div>
    </div>
</template>
