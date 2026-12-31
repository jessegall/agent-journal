<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReaderFieldValue from "@components/reader/ReaderFieldValue.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsFact from "@components/settings/SettingsFact.vue";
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

const isUpdating = computed(() => system.value.isUpdating);
</script>

<template>
    <section data-version-summary>
        <dl class="m-0">
            <template v-for="field in version.fields" :key="field.label">
                <SettingsFact :term="field.label"><ReaderFieldValue :field="field" /></SettingsFact>
            </template>
        </dl>
        <SettingsContent is-tight>
            <div class="flex items-center gap-2">
                <PageActionButton :action="version.updateAction" is-primary :pending="isUpdating" />
                <template v-if="version.logAction">
                    <PageActionButton :action="version.logAction" data-version-log-open />
                </template>
            </div>
        </SettingsContent>
    </section>
</template>
