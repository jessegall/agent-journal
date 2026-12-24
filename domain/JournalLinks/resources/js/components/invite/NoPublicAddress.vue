<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * Why this journal cannot invite another one: nobody outside can reach its address.
 */

// ----------[ Setup ]----------

defineProps<{
    address: string;
}>();
</script>

<template>
    <div class="flex items-center gap-3 rounded-card border border-border px-3 py-2.5" data-no-public-address>
        <span class="grid size-9 flex-none place-items-center rounded-full bg-chip text-tone-warn">
            <Icon name="warn" :size="16" />
        </span>
        <div class="flex min-w-0 flex-col">
            <span class="text-field text-text">{{ translate("journal-links.frontend.invite.unreachable") }}</span>
            <span class="truncate text-small text-text-3">{{ address }}</span>
        </div>
    </div>
</template>
