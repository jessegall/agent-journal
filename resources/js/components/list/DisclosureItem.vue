<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import { ref, useId, watch } from "vue";

/**
 * A list row that opens and shuts its detail under it: a chevron before the row's own lead, title and subline, and
 * the detail while the row is open. A row open by default opens, or shuts, again when that changes.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        variant?: "single" | "two";
        isOpenByDefault?: boolean;
    }>(),
    {
        variant: "two",
        isOpenByDefault: false,
    },
);

// ----------[ State ]----------

const isOpen = ref(props.isOpenByDefault);

// ----------[ Composables ]----------

const detailId = useId();

// ----------[ Watchers ]----------

watch(
    () => props.isOpenByDefault,
    (isOpenNow) => (isOpen.value = isOpenNow),
);

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <li data-disclosure-item>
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
        <template v-if="isOpen">
            <div :id="detailId" class="border-b border-line" data-disclosure-detail>
                <slot name="detail" />
            </div>
        </template>
    </li>
</template>
