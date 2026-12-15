<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import GhostButton from "@components/button/GhostButton.vue";

/**
 * The way back from a record to its list, where only one of them fits.
 */

// ----------[ Setup ]----------

defineProps<{
    back: { href: string; label: string };
}>();
</script>

<template>
    <div class="flex-none px-3 pt-3 @2xl:hidden">
        <GhostButton :href="back.href" size="small" preserve-scroll>
            <Icon name="arrow" :size="12" class="rotate-180" />
            <span>{{ back.label }}</span>
        </GhostButton>
    </div>
</template>
