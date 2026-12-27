<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import BaseButton from "@components/button/BaseButton.vue";
import { computed, ref, useId, watch } from "vue";

/**
 * A list row that opens and shuts its detail under it: a chevron before the row's own lead, title and subline, and
 * the detail while the row is open. A row open by default opens, or shuts, again when that changes.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        variant?: "single" | "two" | "custom";
        isOpenByDefault?: boolean;
        canOpen?: boolean;
        row?: "beside" | "whole";
        rowAttributes?: Record<string, string | undefined>;
    }>(),
    {
        variant: "two",
        isOpenByDefault: false,
        canOpen: true,
        row: "whole",
    },
);

const open = defineModel<boolean | undefined>("open", { default: undefined });

// A row fills the item, or leaves room for what stands after it.
const ROWS = {
    beside: "flex min-h-10 min-w-0 flex-1 items-center gap-2.25 py-1 pr-4 pl-4 text-left text-field pointer-coarse:min-h-12",
    whole: "flex min-h-9 w-full items-center gap-2.25 pr-6 pl-4 text-left text-field pointer-coarse:min-h-11",
};

const PRESSABLE_ROW =
    "hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus";

// ----------[ State ]----------

const ownOpen = ref(props.isOpenByDefault);

// ----------[ Composables ]----------

const detailId = useId();

// ----------[ Computed ]----------

const isOpen = computed({
    get: () => open.value ?? ownOpen.value,
    set: (value: boolean) => {
        if (open.value === undefined) ownOpen.value = value;
        else open.value = value;
    },
});

// ----------[ Watchers ]----------

watch(
    () => props.isOpenByDefault,
    (isOpenNow) => (ownOpen.value = isOpenNow),
);

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
}

function close(): void {
    isOpen.value = false;
}
</script>

<template>
    <li data-disclosure-item>
        <template v-if="variant === 'custom'">
            <div class="flex min-w-0 items-center" v-bind="rowAttributes">
                <component
                    :is="canOpen ? BaseButton : 'div'"
                    :class="[ROWS[row], { [PRESSABLE_ROW]: canOpen }]"
                    :aria-expanded="canOpen ? isOpen : undefined"
                    :aria-controls="canOpen ? detailId : undefined"
                    @click="canOpen && toggle()"
                >
                    <span class="grid w-3 flex-none text-text-3">
                        <template v-if="canOpen">
                            <Icon
                                name="chevron"
                                :size="12"
                                class="transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                                :class="{ 'rotate-90': isOpen }"
                            />
                        </template>
                    </span>
                    <slot name="row" />
                </component>
                <slot name="after-row" />
            </div>
        </template>
        <template v-else>
            <ListItem
                :variant="variant"
                :selected="isOpen"
                :aria-expanded="isOpen"
                :aria-controls="detailId"
                @click="toggle"
            >
                <template #lead>
                    <span class="flex flex-none items-center gap-1.5">
                        <Icon
                            name="chevron"
                            :size="12"
                            class="text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                            :class="isOpen && 'rotate-90'"
                        />
                        <slot name="lead" />
                    </span>
                </template>
                <template #title><slot name="title" /></template>
                <template v-if="$slots.subline" #subline><slot name="subline" /></template>
            </ListItem>
        </template>
        <template v-if="isOpen">
            <div
                :id="detailId"
                :class="variant === 'custom' ? undefined : 'border-b border-line'"
                data-disclosure-detail
            >
                <slot name="detail" :close="close" />
            </div>
        </template>
    </li>
</template>
