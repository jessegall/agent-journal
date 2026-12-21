<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { dateTime } from "@shared/format";
import type { ReaderFieldData } from "@generated/types/core";

/**
 * What a project is: its number, and when and by whom it was added.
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
                    <FactItem :term="field.label">
                        {{ field.isTime ? dateTime(field.value) : field.value }}
                    </FactItem>
                </template>
            </FactList>
        </TitledSection>
    </div>
</template>
