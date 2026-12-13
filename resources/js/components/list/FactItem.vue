<script setup lang="ts">
// ----------[ Setup ]----------

defineProps<{
    term: string;
    header?: boolean;
}>();
</script>
<template>
    <div :class="header ? 'flex flex-col gap-0.5 px-2.5 py-1.5 md:flex-row md:gap-3' : 'contents'">
        <dt class="text-text-3" :class="{ 'md:w-40 md:flex-none': header }">{{ term }}</dt>
        <dd class="m-0 min-w-0 text-text-2 [overflow-wrap:anywhere]"><slot /></dd>
    </div>
</template>
