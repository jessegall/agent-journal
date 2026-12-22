<script setup lang="ts">
import type { PluginRefusalData } from "@generated/types/plugins";
import PluginBand from "./PluginBand.vue";

/**
 * Why the last change was refused, in the page itself; nothing while none was.
 */

// ----------[ Setup ]----------

defineProps<{
    refusal: PluginRefusalData | null;
}>();
</script>

<template>
    <template v-if="refusal">
        <div class="px-4 py-4 @min-[700px]:px-6">
            <PluginBand
                icon="alert"
                :title="refusal.title"
                :detail="refusal.detail ?? undefined"
                :tone="refusal.isWarning ? 'warn' : 'danger'"
                data-plugin-refusal
            >
                <slot />
            </PluginBand>
        </div>
    </template>
</template>
