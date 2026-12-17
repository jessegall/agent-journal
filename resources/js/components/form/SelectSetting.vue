<script setup lang="ts" generic="Value extends string | number">
import SettingItem from "@components/display/SettingItem.vue";
import Select from "@components/form/Select.vue";

/**
 * A compact setting row: its title on the left and a dropdown of one width on the right, so rows stacked together
 * keep their dropdowns aligned.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    options: readonly { value: Value; label: string }[];
}>();

const value = defineModel<Value | null>({ default: null });
</script>

<template>
    <SettingItem v-slot="{ titleId }" compact width="short" :title="title" class="py-1.5">
        <div class="flex justify-end">
            <div class="w-36" data-select-setting-field>
                <Select v-model="value" :options="options" :aria-labelledby="titleId" narrow />
            </div>
        </div>
    </SettingItem>
</template>
