<script setup lang="ts">
import Checkbox from "@components/form/Checkbox.vue";
import type { ToolkitPickData } from "@/generated/types/toolkits";

/**
 * One toolkit or tool that can be ticked, with the commands it gives.
 */

// ----------[ Setup ]----------

defineProps<{
    pick: ToolkitPickData;
}>();

const chosen = defineModel<string[]>({ required: true });
</script>

<template>
    <label
        class="flex min-h-11 cursor-pointer items-center gap-2.5 border-b border-line px-4 py-1.5 hover:bg-hover has-focus-visible:bg-hover"
    >
        <Checkbox v-model="chosen" :value="pick.pin" :data-pick="pick.pin" />
        <span class="min-w-0 flex-1">
            <span class="block truncate text-field text-text">{{ pick.name }}</span>
            <span class="block truncate font-mono text-badge text-text-3">{{ pick.commands.join(", ") }}</span>
        </span>
        <span class="text-small text-text-3">{{ pick.type }}</span>
    </label>
</template>
