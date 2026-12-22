<script setup lang="ts">
/**
 * The two columns of a profile's page, one under the other where there is no room: its main part, and what its agents
 * run on beside it.
 */
</script>

<template>
    <div
        class="border-t border-line @min-[700px]:grid @min-[700px]:grid-cols-[minmax(0,1fr)_300px] @min-[1100px]:grid-cols-[minmax(0,1fr)_360px]"
    >
        <div class="min-w-0 divide-y divide-line"><slot name="main" /></div>
        <div class="min-w-0 divide-y divide-line border-t border-line @min-[700px]:border-t-0 @min-[700px]:border-l">
            <slot name="side" />
        </div>
    </div>
</template>
