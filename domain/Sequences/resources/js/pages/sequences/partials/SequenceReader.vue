<script setup lang="ts">
import Button from "@components/button/Button.vue";
import HintText from "@components/Text/HintText.vue";
import NumberedStep from "./NumberedStep.vue";
import Reader from "@components/reader/Reader.vue";
import StepList from "./StepList.vue";
import { edit } from "@generated/routes/sequences";
import type { SequenceDetail } from "@generated/types/sequences";

/**
 * The sequence chosen in the list: its name and summary, its steps with when each runs and when it is done, and the way
 * to edit them.
 */
defineProps<{ sequence: SequenceDetail }>();
</script>

<template>
    <Reader compact :title="sequence.name" :abstract="sequence.summary ?? undefined" data-sequence-reader>
        <template #actions>
            <Button :href="edit.url(sequence.id)" variant="bordered" size="small">Edit steps</Button>
        </template>
        <StepList data-sequence-steps>
            <template v-for="(step, place) in sequence.steps" :key="step.id">
                <NumberedStep :number="place + 1">
                    <div>
                        <p>{{ step.title }}</p>
                        <HintText>Runs when {{ step.runsWhen }} · done when {{ step.doneWhen }}</HintText>
                    </div>
                </NumberedStep>
            </template>
        </StepList>
    </Reader>
</template>
