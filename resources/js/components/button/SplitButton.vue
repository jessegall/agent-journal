<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";

/**
 * An action whose other ways sit behind a chevron: a main button with its icon and label, and a chevron read by its
 * menu label that opens a Menu of the other ways.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    icon?: IconName;
    menuLabel: string;
    isCallToAction?: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    create: [];
}>();

const SHARED_TRIGGER =
    "h-6 rounded-l-none rounded-r-button border border-l-0 px-1.5 focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";

const BORDERED_TRIGGER = `${SHARED_TRIGGER} border-border-2 bg-background text-text hover:bg-hover`;
const CALL_TO_ACTION_TRIGGER = `${SHARED_TRIGGER} border-brand border-l-[color-mix(in_srgb,var(--on-brand)_20%,var(--brand))] bg-brand text-on-brand hover:brightness-112`;

// ----------[ Computed ]----------

const menu = computed(() => ({
    label: props.menuLabel,
    disabled: props.disabled,
    triggerClass: props.isCallToAction ? CALL_TO_ACTION_TRIGGER : BORDERED_TRIGGER,
}));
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
        <Menu v-bind="menu">
            <template #trigger>
                <Icon name="caret" :size="14" />
            </template>
            <slot />
        </Menu>
    </div>
</template>
