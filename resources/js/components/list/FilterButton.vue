<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import type { DriverMarkData } from "@generated/types/core";

/**
 * One filter of a list: a button that says what it is, or once something is chosen what that is with a cross that clears
 * it, and opens its choices. On a phone the choices come up as a sheet.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        chosenText?: string | null;
        clearLabel: string;
        width?: number;
        isWide?: boolean;
        isTight?: boolean;
        raised?: boolean;
        leadIcon?: IconName | null;
        leadPerson?: { name: string; mark: DriverMarkData | null } | null;
    }>(),
    {
        chosenText: null,
        width: 232,
        isWide: false,
        isTight: false,
        raised: false,
        leadIcon: null,
        leadPerson: null,
    },
);

const emit = defineEmits<{
    clear: [];
    closed: [];
}>();

const open = defineModel<boolean>("open", { default: false });

// ----------[ State ]----------

const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");
const trigger = useTemplateRef<HTMLElement>("root");

// ----------[ Computed ]----------

const isOn = computed(() => props.chosenText !== null);

const padding = computed(() => {
    if (!props.isTight) return "max-sm:px-3.5";

    return isOn.value ? "max-sm:px-3" : "max-sm:gap-1 max-sm:px-2.5";
});

// ----------[ Methods ]----------

function focus(): void {
    trigger.value?.querySelector<HTMLElement>("[data-filter]")?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    focus,
});
</script>

<template>
    <div ref="root" class="relative flex min-w-0" :class="{ 'w-full': isWide }">
        <Popover
            ref="popover"
            v-model:open="open"
            :label="label"
            :width="width"
            :raised="raised"
            sheet-on-phone
            @closed="emit('closed')"
        >
            <template #trigger="{ open: isExpanded, panelId }">
                <BaseButton
                    aria-haspopup="dialog"
                    :aria-expanded="isExpanded"
                    :aria-controls="panelId"
                    class="inline-flex h-7.5 min-w-0 items-center gap-1.5 rounded-button border px-2.5 text-field whitespace-nowrap transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus max-sm:h-11"
                    :class="[
                        isOn || isExpanded ? 'border-border-3 bg-sel text-text' : 'border-border-2 text-text-2',
                        isWide ? 'w-full' : 'max-w-72',
                        padding,
                        { 'pr-7 max-sm:pr-11': isOn },
                    ]"
                    :title="chosenText ?? undefined"
                    :data-filter="label"
                    @click="popover?.toggle()"
                >
                    <Icon v-if="isOn && leadIcon" :name="leadIcon" :size="13" class="flex-none text-text-3" />
                    <ActorAvatar v-if="isOn && leadPerson" :name="leadPerson.name" :mark="leadPerson.mark" />
                    <span class="min-w-0 flex-1 truncate text-left">{{ chosenText ?? label }}</span>
                    <template v-if="!isOn"><Icon name="caret" :size="12" class="flex-none text-text-3" /></template>
                </BaseButton>
            </template>
            <slot />
        </Popover>
        <template v-if="isOn">
            <BaseButton
                class="absolute inset-y-0 right-0 grid w-7 place-items-center text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-sm:w-11"
                :aria-label="clearLabel"
                data-filter-clear
                @click="emit('clear')"
            >
                <Icon name="close" :size="11" />
            </BaseButton>
        </template>
    </div>
</template>
