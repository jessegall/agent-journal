<script setup lang="ts">
import { computed } from 'vue';
import HomePanes from '@/web/pages/web/partials/HomePanes.vue';
import type { HomeData } from '@/types/generated';

/**
 * Home's desk: its layouts and the windows the installed domains offer it. Each window brings its own prop.
 */
const props = defineProps<HomeData>();
// A new object per answer, as the page's data prop was.
const data = computed(() => ({ ...props }));
</script>

<template>
    <div class="@container h-full">
        <HomePanes :home="data" />
    </div>
</template>
