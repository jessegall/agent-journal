<script setup lang="ts">
import SharedLine from "@components/text/SharedLine.vue";
import TypeLine from "@components/text/TypeLine.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The line under the name of an item of a list page, with who finds it as well at its right end.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
}>();
</script>

<template>
    <SharedLine :shared-with="item.sharedWith" :has-menu="item.contextMenu !== null">
        <TypeLine :type="item.lineType" :text="item.line" />
    </SharedLine>
</template>
