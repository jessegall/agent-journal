<script setup lang="ts">
import DialogTitle from "@components/dialog/DialogTitle.vue";
import type { IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";

/**
 * The top of the invite dialog: its icon and title, with what the title is a name of under it.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
    note?: string;
}>();
</script>

<template>
    <div class="flex min-w-0 items-center gap-3">
        <IconTile :icon="icon" />
        <div class="min-w-0">
            <DialogTitle>{{ title }}</DialogTitle>
            <template v-if="note">
                <p class="m-0 text-small text-text-3">{{ note }}</p>
            </template>
        </div>
    </div>
</template>
