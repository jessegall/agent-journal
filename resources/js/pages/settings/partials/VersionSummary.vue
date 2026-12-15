<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import type { VersionData } from "@/generated/types/core";

/**
 * The Updates section's version of the journal: where it stands, the version that runs, the newest one of its branch,
 * and Update now.
 */

// ----------[ Setup ]----------

defineProps<{
    version: VersionData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="flex flex-col items-start gap-3 px-5.5 pt-4.5" data-version-summary>
        <ReaderFieldList class="self-stretch" :fields="version.fields" />
        <PageActionButton :action="version.updateAction" is-primary />
    </section>
</template>
