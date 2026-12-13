<script setup lang="ts">
import NameBlock from "@components/text/NameBlock.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A boxed list of names that are done, each with a tick and, where it has one, a line under it.
 */

// ----------[ Setup ]----------

defineProps<{
    items: { name: string; line?: string }[];
}>();
</script>

<template>
    <ul
        class="m-0 flex w-full list-none flex-col divide-y divide-border rounded-card border border-border p-0"
        data-ticked-list
    >
        <template v-for="(item, index) in items" :key="`${index}-${item.name}`">
            <li class="flex items-center gap-2.5 px-3 py-2.5 text-field text-text">
                <NameBlock>
                    <template #title>{{ item.name }}</template>
                    <template v-if="item.line" #subline>{{ item.line }}</template>
                </NameBlock>
                <span class="text-tone-good"><Icon name="tick" :size="14" /></span>
            </li>
        </template>
    </ul>
</template>
