<script setup lang="ts">
import Reader from "@library/Reader";
import { Link, setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import CreationButton from "@library/CreationButton";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import { edit, index, newMethod as newSequence, sequence as sequenceRoute } from "@generated/routes/sequences";
import type { SequencesPage } from "@generated/types/sequences";
import SequenceEditor from "./SequenceEditor.vue";
import SequenceViews from "./partials/SequenceViews.vue";
import HintText from "@library/HintText";
import NumberedStep from "@library/NumberedStep";
import StepList from "@library/StepList";

/**
 * The sequences, newest first, and beside them the one chosen with its steps, or the editor of a new sequence or of
 * the chosen one's steps.
 */
defineProps<{
    sequences: NonNullable<SequencesPage["sequences"]>;
    chosen: SequencesPage["chosen"];
    editor: SequencesPage["editor"];
    sequenceId: SequencesPage["sequenceId"];
    canDraft: SequencesPage["canDraft"];
    canReadRuns: SequencesPage["canReadRuns"];
}>();

setLayoutProps({ title: "Sequences" });

function detailOf(row: { stepCount: number; summary: string }): string {
    const steps = row.stepCount === 1 ? "1 step" : `${row.stepCount} steps`;

    return row.summary === "" ? steps : `${steps} · ${row.summary}`;
}
</script>

<template>
    <ListReaderLayout
        :narrow-shows="chosen || editor ? 'reader' : 'list'"
        :back="{ href: index.url(), label: 'Sequences' }"
    >
        <template #top>
            <PageHeader title="Sequences" :count="sequences.length">
                <template #actions>
                    <CreationButton
                        label="New sequence"
                        :href="newSequence.url()"
                        :noun="canDraft ? 'sequence' : undefined"
                        plain-way="Write the steps yourself"
                        guided-way="Build it with an agent"
                    />
                </template>
            </PageHeader>
            <template v-if="canReadRuns">
                <SequenceViews current="sequences" />
            </template>
        </template>
        <template #list>
            <template v-if="sequences.length === 0">
                <EmptyState
                    title="No sequences yet"
                    text="A sequence is a list of steps an agent follows the same way each time."
                    icon="sequence"
                >
                    <Button :href="newSequence.url()" variant="primary" size="small">New sequence</Button>
                </EmptyState>
            </template>
            <template v-else>
                <ul role="list" data-sequences>
                    <template v-for="row in sequences" :key="row.id">
                        <li>
                            <Link :href="sequenceRoute.url(row.id)" class="block" preserve-scroll>
                                <ListRow variant="two" opens :selected="row.id === sequenceId">
                                    <template #title>{{ row.name }}</template>
                                    <template #subline>{{ detailOf(row) }}</template>
                                </ListRow>
                            </Link>
                        </li>
                    </template>
                </ul>
            </template>
        </template>
        <template #reader>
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
            <template v-else>
                <ReaderStart
                    icon="sequence"
                    title="Sequences"
                    text="A sequence is steps an agent follows one at a time. Choose one to read it."
                >
                    <Button size="small" :href="newSequence()">New sequence</Button>
                </ReaderStart>
            </template>
        </template>
    </ListReaderLayout>
</template>
