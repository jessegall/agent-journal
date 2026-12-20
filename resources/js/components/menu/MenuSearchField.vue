<script setup lang="ts">
import { useTemplateRef } from "vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The field at the top of a menu or a list that finds an item by its words. Attributes land on the input.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const words = defineModel<string>({ required: true });

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof Input>>("input");

// ----------[ Exports ]----------

defineExpose({
    focus: () => input.value?.focus(),
});
</script>

<template>
    <label class="flex h-8 flex-none items-center gap-2 px-2 text-text-3 pointer-coarse:h-11" data-menu-search>
        <Icon name="search" size="md" />
        <Input
            ref="input"
            v-model="words"
            bare
            type="search"
            autocomplete="off"
            class="min-w-0 flex-1 text-field text-text"
            :aria-label="label"
            :placeholder="label"
            v-bind="$attrs"
        />
    </label>
</template>
