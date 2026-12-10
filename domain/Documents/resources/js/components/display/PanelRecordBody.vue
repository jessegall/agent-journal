<script setup lang="ts">
import Button from "@components/button/Button.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import RichText from "@components/Text/RichText.vue";
import type { PanelRecordStatus } from "../../composables/usePanelRecord";

/**
 * A side panel's scrolling body: the record's text once shown, unavailable to this viewer, Retry after a lost read,
 * or a skeleton while it reads.
 */
defineProps<{ status: PanelRecordStatus; bodyHtml: string | undefined; noun: "document" | "report" }>();
const emit = defineEmits<{ retry: [] }>();
</script>

<template>
    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3">
        <SwitchCase :value="status">
            <template #shown>
                <template v-if="bodyHtml !== undefined">
                    <RichText :html="bodyHtml" />
                </template>
            </template>
            <template #unavailable>
                <p class="text-text-2">This {{ noun }} is not available to you.</p>
            </template>
            <template #failed>
                <RetryNotice>
                    This {{ noun }} could not be read.
                    <template #action>
                        <Button size="small" variant="bordered" @click="emit('retry')">Retry</Button>
                    </template>
                </RetryNotice>
            </template>
            <template #default>
                <SkeletonLines bare height="item" :count="9" :label="`Reading the ${noun}`" />
            </template>
        </SwitchCase>
    </div>
</template>
