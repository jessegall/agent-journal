<script setup lang="ts">
/**
 * The name of a row of bars on one line; on a small chart it has its own line and may break after a slash.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();
</script>

<template>
    <span class="min-w-0 truncate @max-[480px]:[overflow-wrap:anywhere] @max-[480px]:whitespace-normal" :title="name">
        <template v-for="(part, at) in name.split('/')" :key="at">
            <template v-if="at > 0">
                /
                <wbr />
            </template>
            {{ part }}
        </template>
    </span>
</template>
