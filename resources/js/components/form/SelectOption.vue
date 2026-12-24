<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * One row of an open Select: its name, and with a line beneath it a taller row with an icon tile. The highlighted row has
 * the selection fill, with a thin line once the keys moved it. A row ends in a circle, filled in the chosen one, whose name
 * is heavier; one that opens something has none. A long name or line ends in an ellipsis and shows whole in its tooltip.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        id: string;
        label: string;
        line?: string | null;
        icon?: IconName | null;
        tall?: boolean;
        quiet?: boolean;
        opens?: boolean;
        chosen?: boolean;
        active?: boolean;
        keyed?: boolean;
        disabled?: boolean;
        href?: string | null;
    }>(),
    {
        line: null,
        icon: null,
        tall: false,
        quiet: false,
        opens: false,
        chosen: false,
        active: false,
        keyed: false,
        disabled: false,
        href: null,
    },
);

const emit = defineEmits<{
    choose: [];
    point: [];
}>();
</script>

<template>
    <BaseButton
        :id="id"
        :href="disabled ? undefined : (href ?? undefined)"
        :disabled="disabled"
        role="option"
        tabindex="-1"
        :aria-selected="chosen"
        :aria-disabled="disabled || undefined"
        class="group/choice flex w-full shrink-0 items-center gap-2.5 rounded-control px-2.5 py-1.5 text-left text-field outline-none"
        :class="[
            tall ? 'min-h-11.5 max-sm:min-h-13' : 'min-h-8 max-sm:min-h-11',
            disabled ? 'cursor-default' : 'cursor-pointer',
            { 'bg-sel': active, 'shadow-[inset_0_0_0_1px_var(--text-3)]': active && keyed },
        ]"
        :data-highlighted="active || undefined"
        data-select-option
        @mouseenter="emit('point')"
        @mousedown.prevent
        @click="emit('choose')"
    >
        <slot name="lead" />
        <template v-if="icon">
            <span
                class="flex size-7 shrink-0 items-center justify-center rounded-[7px]"
                :class="quiet || disabled ? 'border border-dashed border-border-3' : 'bg-chip'"
            >
                <Icon :name="icon" :size="16" :class="disabled ? 'text-text-4' : 'text-text-2'" />
            </span>
        </template>
        <span class="flex min-w-0 flex-1 flex-col gap-px">
            <span
                class="truncate"
                :class="[chosen ? 'font-medium' : 'font-normal', disabled ? 'text-text-3' : 'text-text']"
                :title="label"
            >
                {{ label }}
            </span>
            <template v-if="line">
                <span class="truncate text-badge text-text-3" :title="line" data-select-option-note>{{ line }}</span>
            </template>
        </span>
        <template v-if="!opens">
            <ChoiceMark :is-chosen="chosen" />
        </template>
    </BaseButton>
</template>
