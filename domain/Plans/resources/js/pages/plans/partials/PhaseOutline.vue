<script setup lang="ts">
import { reactive, useId } from "vue";
import { InfiniteScroll } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import CountedProgress from "./CountedProgress.vue";
import Disclosure from "./Disclosure.vue";
import type { PlanOutlineData } from "@generated/types/plans";
import PhaseTasks from "./PhaseTasks.vue";
import { currentPhaseRule, progressText } from "../../../planStyles";

defineProps<{ outline: PlanOutlineData }>();
const idPrefix = useId();
const expanded = reactive(new Set<string>());

function headingId(number: string): string {
    return `${idPrefix}-phase-${number}`;
}

function toggle(number: string): void {
    if (expanded.delete(number)) return;
    expanded.add(number);
}

function focusHeading(number: string): void {
    document.getElementById(headingId(number))?.focus();
}
</script>

<template>
    <section class="mt-4 flex flex-col gap-3" aria-label="Phases">
        <InfiniteScroll data="phaseHeadings" as="ol" manual only-next preserve-url class="flex flex-col gap-3">
            <template v-for="heading in outline.phases" :key="heading.number">
                <li class="flex flex-col gap-1.5 border-t border-border pt-3">
                    <h3
                        :id="headingId(heading.number)"
                        tabindex="-1"
                        class="text-body font-medium outline-none focus-visible:outline-2 focus-visible:outline-text"
                    >
                        <Disclosure
                            :expanded="expanded.has(heading.number)"
                            :controls="`${headingId(heading.number)}-tasks`"
                            @toggle="toggle(heading.number)"
                        >
                            <span class="tabular-nums">Phase {{ heading.number }}</span>
                            <span class="[overflow-wrap:anywhere]">{{ heading.title }}</span>
                        </Disclosure>
                    </h3>
                    <template v-if="heading.isCurrent">
                        <span class="text-small font-medium text-text-2" :title="currentPhaseRule">Current phase</span>
                    </template>
                    <CountedProgress
                        :owner="`phase ${heading.number}`"
                        :finished="heading.finishedTasks"
                        :total="heading.totalTasks"
                        :text="progressText(heading)"
                    />
                    <div
                        v-if="expanded.has(heading.number)"
                        :id="`${headingId(heading.number)}-tasks`"
                        role="region"
                        :aria-labelledby="headingId(heading.number)"
                    >
                        <PhaseTasks
                            :number="heading.number"
                            :revision="heading.revision"
                            @ended="focusHeading(heading.number)"
                        />
                    </div>
                </li>
            </template>
            <template #next="{ fetch, hasMore, loading }">
                <li v-if="hasMore">
                    <Button size="small" variant="bordered" :pending="loading" @click="fetch">More phases</Button>
                </li>
            </template>
        </InfiniteScroll>
    </section>
</template>
