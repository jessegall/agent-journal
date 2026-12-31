<script setup lang="ts">
import type { SystemStylesData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import SystemCorners from "./SystemCorners.vue";
import SystemShadows from "./SystemShadows.vue";
import SystemSizes from "./SystemSizes.vue";
import SystemSpaces from "./SystemSpaces.vue";

/**
 * The corners, spaces, shadows and sizes of a design system.
 */

// ----------[ Setup ]----------

defineProps<{
    shape: NonNullable<SystemStylesData["shape"]>;
}>();
</script>

<template>
    <section
        class="grid gap-10 border-t border-line px-5 py-8 @min-[900px]:grid-cols-[300px_minmax(0,1fr)] @min-[900px]:px-9"
        data-system-shape
    >
        <h2 class="m-0 text-stat font-semibold">{{ translate("artifacts.frontend.system.shape") }}</h2>
        <div class="grid min-w-0 gap-7">
            <template v-if="shape.corners.length > 0">
                <SystemCorners :corners="shape.corners" />
            </template>
            <template v-if="shape.spaces.length > 0">
                <SystemSpaces :spaces="shape.spaces" />
            </template>
            <template v-if="shape.shadows.length > 0">
                <SystemShadows :shadows="shape.shadows" />
            </template>
            <template v-if="shape.sizes.length > 0">
                <SystemSizes :sizes="shape.sizes" />
            </template>
        </div>
    </section>
</template>
