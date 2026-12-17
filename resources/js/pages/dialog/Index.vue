<script setup lang="ts">
import DialogPageLayout from "@layouts/DialogPageLayout.vue";
import type { DialogPageData, PageComponentData } from "@generated/types/core";

/**
 * Every dialog page: the dialog layout given the page's frame, its body and the page's other values.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: DialogPageData;
    body: PageComponentData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <DialogPageLayout :dialog="dialog" :body="body" :page-props="{ ...$attrs }" />
</template>
