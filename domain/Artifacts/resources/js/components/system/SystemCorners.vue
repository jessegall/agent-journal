<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";

/**
 * The corners of a design system, each drawn on a square.
 */

// ----------[ Setup ]----------

defineProps<{
    corners: NonNullable<SystemStylesData["shape"]>["corners"];
}>();
</script>

<template>
    <div>
        <h3 class="m-0 mb-3 text-body font-semibold">
            {{ translate("artifacts.frontend.system.corners") }}
        </h3>
        <div class="grid grid-cols-5 gap-3 @min-[900px]:grid-cols-10">
            <template v-for="corner in corners" :key="corner.name">
                <p class="m-0 min-w-0 text-small text-text-3">
                    <i
                        class="mb-2 block size-14 border border-border-3 bg-chip"
                        :style="{ borderRadius: corner.value ?? undefined }"
                    />
                    <b class="block truncate font-medium text-text">{{ corner.name }}</b>
                    {{ corner.value }}
                </p>
            </template>
        </div>
    </div>
</template>
