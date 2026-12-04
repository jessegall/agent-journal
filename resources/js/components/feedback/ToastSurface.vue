<script setup lang="ts">
defineProps<{ tone?: "normal" | "failure" | "success" }>();
</script>
<template>
    <div class="flex items-center gap-2.5 rounded-menu border px-3 py-[9px] text-small shadow-pop"
         :class="{
             normal: 'border-border-2 bg-raised text-text-2',
             failure: 'border-danger bg-raised text-text-2',
             success: 'border-brand bg-brand text-on-brand',
         }[tone ?? 'normal']">
        <slot name="leading" />
        <div class="min-w-0 flex-1"><slot name="message"><slot /></slot></div>
        <slot name="actions" />
    </div>
</template>
