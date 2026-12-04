<script setup lang="ts">
import { useId } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";

/**
 * A titled run of MenuItems inside a Menu: a GroupLabel in its menu place above the items in the default slot.
 * The items sit in a role group named by the heading. The group takes no key: the Menu moves between its items. A
 * group whose heading says nothing new, such as the only group, hides it from sight and keeps it for screen readers.
 */
defineProps<{ label: string; hidesLabel?: boolean }>();

const labelId = `menu-group-${useId()}`;
</script>

<template>
    <div role="group" :aria-labelledby="labelId">
        <GroupLabel :id="labelId" place="menu" :class="{ 'sr-only': hidesLabel }">{{ label }}</GroupLabel>
        <slot />
    </div>
</template>
