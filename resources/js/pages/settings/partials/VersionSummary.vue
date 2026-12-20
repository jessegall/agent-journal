<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import { useAppContext } from "@/framework/appContext";
import type { VersionData } from "@/generated/types/core";

/**
 * The System section's version of the journal: where it stands, the version that runs, the newest one of its branch,
 * Update now, which waits while an update works, and Show log.
 */

// ----------[ Setup ]----------

defineProps<{
    version: VersionData;
}>();

// ----------[ Composables ]----------

const { system } = useAppContext();

// ----------[ Computed ]----------

const isUpdating = computed(() => system.value?.isUpdating ?? false);
</script>

<template>
    <section class="flex flex-col items-start gap-3" data-version-summary>
        <ReaderFieldList class="self-stretch" is-wide :fields="version.fields" />
        <div class="flex items-center gap-2">
            <PageActionButton :action="version.updateAction" is-primary :pending="isUpdating" />
            <template v-if="version.logAction">
                <PageActionButton :action="version.logAction" data-version-log-open />
            </template>
        </div>
    </section>
</template>
