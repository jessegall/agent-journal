<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import FactList from "@components/list/FactList.vue";
import ReaderField from "@components/reader/ReaderField.vue";
import type { ReaderFieldData } from "@generated/types/core";

/**
 * What a project is: its number, the letters of its tasks, which are changed here, and when and by whom it was added.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    fields: readonly ReaderFieldData[];
}>();
</script>

<template>
    <div class="px-6 py-4" data-project-facts>
        <TitledSection :title="title" :level="3" compact>
            <FactList>
                <template v-for="field in fields" :key="field.label">
                    <ReaderField :field="field" />
                </template>
            </FactList>
        </TitledSection>
    </div>
</template>
