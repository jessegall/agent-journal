<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A boxed list of names that are done, each with a tick.
 */
defineProps<{ names: string[] }>();
</script>

<template>
    <ul class="m-0 flex w-full list-none flex-col divide-y divide-border rounded-card border border-border p-0" data-ticked-list>
        <template v-for="name in names" :key="name">
            <li class="flex items-center gap-2.5 px-3 py-2.5 text-field text-text">
                <span class="min-w-0 flex-1 truncate">{{ name }}</span>
                <span class="text-tone-good"><Icon name="tick" :size="14" /></span>
            </li>
        </template>
    </ul>
</template>
