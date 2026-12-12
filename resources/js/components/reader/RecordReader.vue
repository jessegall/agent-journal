<script setup lang="ts">
/**
 * One record beside its list, as its page sends it: a line above the title, the title with the record's actions, a
 * line under it, its state and fields, a body of text and titled sections of lines. An action opens its form as a
 * dialog. What the page adds below them, such as a list that scrolls, goes in its slot.
 */
import { computed, ref } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import TitledSection from "@components/display/TitledSection.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Reader from "@components/reader/Reader.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import RichText from "@components/Text/RichText.vue";
import type { PageActionData, RecordReaderData } from "@/generated/types/core";

const props = defineProps<{ reader: RecordReaderData; fills?: boolean }>();

// The reader's actions as one set: the leading ones stand out, the others beside them.
const actions = computed(() => ({
    primary: props.reader.primaryActions[0],
    secondary: [...props.reader.primaryActions.slice(1), ...props.reader.secondaryActions],
}));
const hasActions = computed(() => props.reader.primaryActions.length + props.reader.secondaryActions.length > 0);
const hasFacts = computed(() => props.reader.state !== undefined || props.reader.fields.length > 0);

// The form the chosen action opens; none while no dialog is open.
const openForm = ref<string | null>(null);
const shownForm = computed(() => props.reader.forms.find((form) => form.dialog === openForm.value));

function openDialog(action: PageActionData): void {
    openForm.value = action.dialog;
}
</script>

<template>
    <div class="h-full" :class="fills ? 'overflow-hidden' : 'overflow-y-auto'">
        <Reader :title="reader.title" :abstract="reader.subtitle" :fills="fills">
            <template v-if="reader.meta" #meta>
                <span class="font-mono tabular-nums" data-reader-meta>{{ reader.meta }}</span>
            </template>
            <template v-if="hasActions" #actions>
                <HeaderActions :actions="actions" @dialog="openDialog" />
            </template>
            <div class="space-y-5 pt-3" :class="{ 'flex min-h-0 flex-1 flex-col': fills }">
                <template v-if="hasFacts">
                    <FactList>
                        <template v-if="reader.state">
                            <FactItem term="State"><StateBadge v-bind="reader.state" /></FactItem>
                        </template>
                        <template v-for="field in reader.fields" :key="field.label">
                            <FactItem :term="field.label">{{ field.value }}</FactItem>
                        </template>
                    </FactList>
                </template>
                <template v-if="reader.bodyHtml">
                    <RichText class="text-body" :html="reader.bodyHtml" data-reader-body />
                </template>
                <template v-else-if="reader.body">
                    <p class="whitespace-pre-wrap text-body text-text">{{ reader.body }}</p>
                </template>
                <template v-for="section in reader.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact>
                        <ReaderLines :lines="section.lines" />
                    </TitledSection>
                </template>
                <slot />
            </div>
        </Reader>
        <template v-if="shownForm">
            <CreationDialog :form="shownForm" @close="openForm = null" />
        </template>
    </div>
</template>
