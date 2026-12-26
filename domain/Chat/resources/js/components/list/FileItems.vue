<script setup lang="ts">
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * One page of files in the view the viewer chose: the tiles it is given, or the list.
 */

// ----------[ Setup ]----------

defineProps<{
    view: "grid" | "list";
}>();
</script>

<template>
    <SwitchCase :value="view">
        <template #grid>
            <slot name="tiles" />
        </template>
        <template #list>
            <slot name="items" />
        </template>
    </SwitchCase>
</template>
