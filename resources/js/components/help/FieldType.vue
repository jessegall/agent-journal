<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * What a field of a tool holds, in a few words; for one with fields inside it, a button that folds those.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    folds: boolean;
}>();

const isOpen = defineModel<boolean>("isOpen", { required: true });

// ----------[ Methods ]----------

function toggle(): void {
    if (props.folds) isOpen.value = !isOpen.value;
}
</script>

<template>
    <component
        :is="folds ? BaseButton : 'span'"
        :aria-expanded="folds ? isOpen : undefined"
        class="flex items-center gap-1.5 text-small text-text-3 max-[760px]:text-body"
        :class="{ 'hover:text-text focus-visible:outline-2 focus-visible:outline-focus': folds }"
        @click="toggle"
    >
        {{ label }}
        <template v-if="folds">
            <Icon name="chevron" :size="10" :class="{ 'rotate-90': isOpen }" />
        </template>
    </component>
</template>
