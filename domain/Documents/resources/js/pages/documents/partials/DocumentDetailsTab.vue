<script setup lang="ts">
import { computed } from "vue";
import { settleDocument } from "@generated/routes/documents";
import type { DocumentDetailsPage, DocumentPageTargetData } from "@generated/types/documents";
import RecordDetails from "./RecordDetails.vue";

/**
 * A document's Details tab: who edits it, what needs attention and how it was settled.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: DocumentPageTargetData; details: DocumentDetailsPage["details"] }>();
const record = computed(() => props.target.document);
const holder = computed(() => props.target.editing.holder ?? "someone else");
const editingWord = computed(
    () => ({ free: "free", held_by_viewer: "held by you", held: `held by ${holder.value}` })[props.target.editing.status],
);
</script>

<template>
    <RecordDetails
        :label="`doc ${record.number}`"
        :editing="editingWord"
        :attention="record.attention"
        :settlements="details.settlements"
        :settle-url="settleDocument.url(record.number)"
        :revision="Number(record.revision)"
    />
</template>
