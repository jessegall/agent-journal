<script setup lang="ts">
import { computed, ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import { useAppContext } from "@/framework/appContext";
import type { VersionData } from "@/generated/types/core";
import UpdateLogDialog from "./UpdateLogDialog.vue";

/**
 * The System section's version of the journal: where it stands, the version that runs, the newest one of its branch,
 * Update now, which waits while an update works, and Show log.
 */

// ----------[ Setup ]----------

defineProps<{
    version: VersionData;
}>();

// ----------[ State ]----------

const isLogOpen = ref(false);

// ----------[ Composables ]----------

const { system } = useAppContext();

// ----------[ Computed ]----------

const isUpdating = computed(() => system.value?.isUpdating ?? false);

// ----------[ Methods ]----------

function openLog(): void {
    isLogOpen.value = true;
}

function closeLog(): void {
    isLogOpen.value = false;
}
</script>

<template>
    <section class="flex flex-col items-start gap-3" data-version-summary>
        <ReaderFieldList class="self-stretch" :fields="version.fields" />
        <div class="flex items-center gap-2">
            <PageActionButton :action="version.updateAction" is-primary :pending="isUpdating" />
            <template v-if="version.logDialog">
                <SecondaryButton size="small" data-version-log-open @click="openLog">
                    {{ version.logDialog.openLabel }}
                </SecondaryButton>
            </template>
        </div>
        <template v-if="version.logDialog && isLogOpen">
            <UpdateLogDialog :dialog="version.logDialog" @close="closeLog" />
        </template>
    </section>
</template>
