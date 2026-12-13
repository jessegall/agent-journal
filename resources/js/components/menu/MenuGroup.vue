<script setup lang="ts">
import { useId } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";

/**
 * A titled run of MenuItems inside a Menu: a GroupLabel in its menu place above the items in the default slot.
 * The items sit in a role group named by the heading. The group takes no key: the Menu moves between its items. A
 * group whose heading says nothing new, such as the only group, hides it from sight and keeps it for screen readers.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    hidesLabel?: boolean;
}>();

const LABEL_ID = `menu-group-${useId()}`;
</script>

<template>
    <div role="group" :aria-labelledby="LABEL_ID">
        <GroupLabel :id="LABEL_ID" place="menu" :class="{ 'sr-only': hidesLabel }">{{ label }}</GroupLabel>
        <slot />
    </div>
</template>
