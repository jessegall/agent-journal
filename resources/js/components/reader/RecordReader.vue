<script setup lang="ts">
/**
 * One record beside its list, as its page sends it: a line above the title, the title with the record's actions, a
 * line under it, its state and fields, a body of text and titled sections of lines. An action opens its form as a
 * dialog. What the page adds below them goes in its slot, which has no padding, and beside the actions in `actions`.
 */
import { computed, ref } from "vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import Reader from "@components/reader/Reader.vue";
import RecordContent from "@components/reader/RecordContent.vue";
import type { PageActionData, RecordReaderData } from "@/generated/types/core";

const props = defineProps<{
    reader: RecordReaderData;
    fills?: boolean;
    back?: { href: string; label: string };
}>();

// The reader's actions as one set: the leading ones stand out, the others beside them.
const actions = computed(() => ({
    primary: props.reader.primaryActions[0],
    secondary: [...props.reader.primaryActions.slice(1), ...props.reader.secondaryActions],
}));
const hasActions = computed(() => props.reader.primaryActions.length + props.reader.secondaryActions.length > 0);
const hasFacts = computed(() => props.reader.state !== undefined || props.reader.fields.length > 0);

const hasContent = computed(
    () =>
        hasFacts.value ||
        props.reader.bodyHtml !== undefined ||
        props.reader.body !== undefined ||
        props.reader.sections.length > 0,
);

// The form the chosen action opens; none while no dialog is open.
const openForm = ref<string | null>(null);
const shownForm = computed(() => props.reader.forms.find((form) => form.dialog === openForm.value));

function openDialog(action: PageActionData): void {
    openForm.value = action.dialog;
}
</script>

<template>
    <PageActionHost @dialog="openDialog">
        <div class="h-full" :class="fills ? 'overflow-hidden' : 'overflow-y-auto'">
            <Reader :title="reader.title" :abstract="reader.subtitle" :fills="fills" :back="back">
                <template v-if="reader.meta && !fills" #meta>
                    <span class="font-mono tabular-nums" data-reader-meta>{{ reader.meta }}</span>
                </template>
                <template v-if="hasActions || $slots.actions" #actions>
                    <template v-if="hasActions">
                        <HeaderActions :actions="actions" />
                    </template>
                    <slot name="actions" />
                </template>
                <template v-if="hasContent">
                    <RecordContent :has-facts="hasFacts" :reader="reader" />
                </template>
                <slot />
            </Reader>
            <template v-if="shownForm">
                <CreationDialog :form="shownForm" @close="openForm = null" />
            </template>
        </div>
    </PageActionHost>
</template>
