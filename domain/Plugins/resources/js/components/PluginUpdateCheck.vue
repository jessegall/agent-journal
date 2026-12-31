<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { PluginRecordData } from "@generated/types/plugins";
import { dateTime } from "@shared/format";

/**
 * The button that looks for an update of a plugin, with when it last did.
 */

// ----------[ Setup ]----------

defineProps<{
    check: NonNullable<PluginRecordData["updateCheck"]>;
}>();
</script>

<template>
    <div class="flex w-full flex-col items-start gap-1 @min-[700px]:w-auto @min-[700px]:items-end">
        <PageActionButton :action="check.action" />
        <template v-if="check.label">
            <p class="m-0 text-small text-text-3" role="status">
                {{ check.label }}
                <template v-if="check.checkedAt"> · {{ dateTime(check.checkedAt) }} </template>
            </p>
        </template>
    </div>
</template>
