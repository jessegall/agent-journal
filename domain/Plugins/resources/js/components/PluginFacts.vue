<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import type { PluginFactData } from "@generated/types/plugins";

/**
 * Facts of a plugin or a check, each with its lines as plain text; code when they are paths and digests.
 */

// ----------[ Setup ]----------

defineProps<{
    facts: readonly PluginFactData[];
    code?: boolean;
}>();
</script>

<template>
    <FactList fixed-terms class="gap-y-2!">
        <template v-for="fact in facts" :key="fact.label">
            <FactItem :term="fact.label">
                <span
                    v-for="line in fact.lines"
                    :key="line"
                    class="block text-text"
                    :class="{ 'font-mono text-small': code }"
                    v-text="line"
                />
            </FactItem>
        </template>
        <slot />
    </FactList>
</template>
