<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import Tooltip from "@components/display/Tooltip.vue";

/**
 * An action whose other ways sit behind a chevron: a main button with its icon and label, and a chevron read by its
 * menu label that opens a Menu of the other ways. The hint is the main half's tooltip, and disabled disables both
 * halves.
 */
defineProps<{
    label: string;
    icon?: IconName;
    hint: string;
    menuLabel: string;
    // The light call-to-action look an empty state's one action takes, instead of the bordered one.
    isCallToAction?: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{ create: [] }>();

const SHARED_TRIGGER = "h-6 rounded-l-none rounded-r-button border border-l-0 px-1.5 focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";
const BORDERED_TRIGGER = `${SHARED_TRIGGER} border-border-2 bg-background text-text hover:bg-hover`;
const CALL_TO_ACTION_TRIGGER = `${SHARED_TRIGGER} border-brand border-l-[color-mix(in_srgb,var(--on-brand)_20%,var(--brand))] bg-brand text-on-brand hover:brightness-112`;
</script>

<template>
    <div class="inline-flex">
        <Tooltip :text="hint">
            <template #default="{ describedBy }">
                <Button
                    :variant="isCallToAction ? 'primary' : 'bordered'"
                    size="small"
                    :disabled="disabled"
                    :aria-describedby="describedBy"
                    class="rounded-r-none focus-visible:z-10"
                    :class="isCallToAction ? '' : 'bg-background text-text'"
                    @click="emit('create')"
                >
                    <template v-if="icon !== undefined">
                        <Icon :name="icon" :size="14" />
                    </template>
                    {{ label }}
                </Button>
            </template>
        </Tooltip>
        <Menu
            :label="menuLabel"
            :disabled="disabled"
            :trigger-class="isCallToAction ? CALL_TO_ACTION_TRIGGER : BORDERED_TRIGGER"
        >
            <template #trigger>
                <Icon name="caret" :size="14" />
            </template>
            <slot />
        </Menu>
    </div>
</template>
