<script setup lang="ts">
// ----------[ Setup ]----------

defineProps<{
    tone?: "quiet" | "danger";
    role?: "note" | "alert" | "status";
}>();
</script>

<template>
    <div
        :role="role ?? 'note'"
        class="flex items-start gap-2 rounded-field border border-line p-3 text-small"
        :class="tone === 'danger' ? 'text-danger' : 'text-text-2'"
    >
        <slot name="leading" />
        <slot />
    </div>
</template>
