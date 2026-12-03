<script setup lang="ts">
import Reader from "@library/Reader";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, PageActionSet, PageView } from "@library/listPageConfig";
import { creationOptions } from "@library/guidedCreation";
import Button from "@library/Button";
import { edit, index, newMethod as newSequence, runs, sequence as sequenceRoute } from "@generated/routes/sequences";
import type { SequencesPage } from "@generated/types/sequences";
import SequenceEditor from "./SequenceEditor.vue";
import HintText from "@library/HintText";
import NumberedStep from "@library/NumberedStep";
import StepList from "@library/StepList";

/**
 * The sequences, newest first, and beside them the one chosen with its steps, or the editor of a new sequence or of
 * the chosen one's steps.
 */
const props = defineProps<{
    sequences: NonNullable<SequencesPage["sequences"]>;
    chosen: SequencesPage["chosen"];
    editor: SequencesPage["editor"];
    sequenceId: SequencesPage["sequenceId"];
    canDraft: SequencesPage["canDraft"];
    canReadRuns: SequencesPage["canReadRuns"];
}>();

type SequenceRow = NonNullable<SequencesPage["sequences"]>[number];

/** The sequences and their runs, as views under the header, for a caller who may read every owner's runs. */
const views: PageView[] = props.canReadRuns
    ? [
        { label: "Sequences", href: index.url(), isCurrent: true },
        { label: "Runs", href: runs.url(), isCurrent: false },
    ]
    : [];

/** New sequence, with the way to build it with an agent beside writing it, when an agent can draft one. */
const actions: PageActionSet = {
    primary: {
        label: "New sequence",
        href: newSequence.url(),
        options: props.canDraft
            ? creationOptions("sequence", newSequence.url(), "Write the steps yourself", "Build it with an agent")
            : undefined,
    },
};

function rowOf(row: SequenceRow): ListPageItem {
    return { key: row.id, label: row.name, subline: detailOf(row), href: sequenceRoute.url(row.id) };
}

function detailOf(row: { stepCount: number; summary: string }): string {
    const steps = row.stepCount === 1 ? "1 step" : `${row.stepCount} steps`;

    return row.summary === "" ? steps : `${steps} · ${row.summary}`;
}
</script>

<template>
    <ListPageLayout
        title="Sequences"
        :items="sequences"
        :row-of="rowOf"
        :selected-key="sequenceId"
        :list-href="index.url()"
        :is-reader-shown="Boolean(chosen || editor)"
        :actions="actions"
        :views="views"
        :empty="{
            icon: 'sequence',
            title: 'No sequences yet',
            text: 'A sequence is a list of steps an agent follows the same way each time.',
        }"
        :start="{
            icon: 'sequence',
            title: 'Sequences',
            text: 'A sequence is steps an agent follows one at a time. Choose one to read it.',
        }"
        data-sequences
    >
        <template v-if="editor || chosen" #reader>
            <template v-if="editor">
                <SequenceEditor v-bind="editor" />
            </template>
            <template v-else-if="chosen">
                <Reader compact :title="chosen.name" :abstract="chosen.summary ?? undefined" data-sequence-reader>
                    <template #actions>
                        <Button :href="edit.url(chosen.id)" variant="bordered" size="small">Edit steps</Button>
                    </template>
                    <StepList data-sequence-steps>
                        <template v-for="(step, place) in chosen.steps" :key="step.id">
                            <NumberedStep :number="place + 1">
                                <div>
                                    <p>{{ step.title }}</p>
                                    <HintText>
                                        Runs when {{ step.runsWhen }} · done when {{ step.doneWhen }}
                                    </HintText>
                                </div>
                            </NumberedStep>
                        </template>
                    </StepList>
                </Reader>
            </template>
        </template>
    </ListPageLayout>
</template>
