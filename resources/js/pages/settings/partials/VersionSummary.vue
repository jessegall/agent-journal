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
        <template v-if="version.lastLog">
            <p class="text-small font-medium text-text-2" data-version-log-label>{{ version.lastLogLabel }}</p>
            <pre
                class="max-h-80 self-stretch overflow-auto rounded-field border border-line bg-bg-2 p-3 font-mono text-badge text-text-2"
                data-version-log
                v-text="version.lastLog"
            ></pre>
        </template>
    </section>
</template>
