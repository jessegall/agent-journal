<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";

/**
 * An action whose other ways sit behind a chevron: a main button with its icon and label, and a chevron read by its
 * menu label that opens a Menu of the other ways.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    icon?: ShownIconName;
    menuLabel: string;
    isCallToAction?: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    create: [];
}>();

// ----------[ Computed ]----------

const menuLook = computed(() => (props.isCallToAction ? "split-strong" : "split"));
</script>

<template>
    <div class="inline-flex">
        <component
            :is="isCallToAction ? PrimaryButton : SecondaryButton"
            size="small"
            :disabled="disabled"
            class="rounded-r-none focus-visible:z-10"
            :class="isCallToAction ? '' : 'bg-background text-text'"
            @click="emit('create')"
        >
            <template v-if="icon">
                <Icon :name="icon" :size="14" />
            </template>
            {{ label }}
        </component>
        <Menu :label="menuLabel" :disabled="disabled" :look="menuLook">
            <template #trigger>
                <Icon name="caret" :size="14" />
            </template>
            <slot />
        </Menu>
    </div>
</template>
