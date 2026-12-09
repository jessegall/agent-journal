<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import type { ProblemAction, ProblemListItemData, ProblemSection } from "@generated/types/problems";
import CopyButton from "@components/button/CopyButton.vue";

/**
 * One problem in the console, by interpolation only: its title, source and since, with a copy of the whole error; an
 * open one with why, what to do, its command, where it was handed for help, and its actions (copy, ask for help,
 * ignore); a closed one with how it ended and when.
 */
const props = defineProps<{
    problem: ProblemListItemData;
    section: ProblemSection;
    busy: boolean;
}>();
const emit = defineEmits<{ act: [ProblemAction]; help: [] }>();

// A closed problem shows a tick; an open one its severity's mark.
const iconName = computed(() => {
    if (props.problem.closedAt) {
        return "tick";
    }

    return props.problem.severity === "error" ? "alert" : "warn";
});
// A closed or ignored problem is muted; an open one takes its severity's colour.
const iconTone = computed(() => {
    if (props.problem.closedAt || props.section === "ignored") {
        return "text-text-3";
    }

    return props.problem.severity === "error" ? "text-danger" : "text-warning";
});
const clock = new Intl.DateTimeFormat(undefined, {
    dateStyle: "short",
    timeStyle: "short",
});
// The error as plain text to paste elsewhere: its title, where and since when, why, and its command.
const errorText = computed(() => {
    const problem = props.problem;
    const since = `Since ${clock.format(new Date(problem.since))}`;
    const lines = [problem.title, problem.source, since, problem.reason, problem.command ?? ""];

    return lines.filter((line) => line !== "").join("\n");
});

</script>

<template>
    <article
        tabindex="-1"
        data-problem-row
        class="grid grid-cols-[1.125rem_1fr] gap-x-2.5 border-t border-border py-4 first:border-t-0 focus-visible:outline-2 focus-visible:outline-focus"
        :class="{ 'opacity-80': problem.closedAt || section === 'ignored' }"
        :aria-label="`${problem.severity === 'error' ? 'Error' : 'Warning'}: ${problem.title}`"
    >
        <Icon :name="iconName" :class="iconTone" />
        <div class="min-w-0 space-y-1.5">
            <h3 class="m-0 text-card font-medium text-text">{{ problem.title }}</h3>
            <p class="m-0 flex flex-wrap items-center gap-2 text-meta text-text-3">
                <span class="rounded-badge bg-chip px-1.5 text-text-2">{{ problem.source }}</span>
                <span>Since {{ clock.format(new Date(problem.since)) }}</span>
                <CopyButton :text="errorText" label="Copy the error" caption="Copy" data-copy-error />
                <template v-if="section === 'ignored'">
                    <Button size="sm" :disabled="busy" @click="emit('act', 'show')">Show again</Button>
                </template>
            </p>
            <template v-if="problem.closedAt">
                <p class="m-0 text-small text-text-2">
                    {{ problem.repairResult || problem.closedReason }}
                </p>
                <p class="m-0 text-meta text-text-3">
                    {{ problem.status === "fixed" ? "Confirmed at" : "Cleared at" }}
                    <time :datetime="problem.closedAt">{{ clock.format(new Date(problem.closedAt)) }}</time>
                </p>
            </template>
            <template v-else-if="section !== 'ignored'">
                <p class="m-0 text-small text-text-2">
                    {{ problem.reason }}
                </p>
                <div class="text-small text-text">
                    <span class="block text-meta text-text-3">What to do</span>
                    {{ problem.advice }}
                    <template v-if="problem.command">
                        <pre
                            class="mt-1.5 overflow-x-auto whitespace-pre-wrap break-all rounded-field border border-border bg-code px-2 py-1.5 font-mono text-[11px]"
                            >{{ problem.command }}</pre
                        >
                    </template>
                </div>
                <template v-if="problem.handoffUrl && problem.recipient">
                    <p class="m-0 text-meta text-text" role="status">
                        {{
                            problem.isRecipientRead
                                ? `${problem.recipient} is looking at it`
                                : `Sent to ${problem.recipient}`
                        }}
                        · <Link :href="problem.handoffUrl">open its chat</Link>
                    </p>
                </template>
                <div class="flex flex-wrap gap-1.5">
                    <template v-if="problem.command">
                        <CopyButton :text="problem.command" label="Copy the command" caption="Copy the command" />
                    </template>
                    <template v-if="problem.hasHelp">
                        <Button
                            size="sm"
                            variant="bordered"
                            :disabled="busy || !!problem.handoffUrl"
                            aria-haspopup="dialog"
                            data-ask-help
                            @click="emit('help')"
                            >Ask for help</Button
                        >
                    </template>
                    <Button
                        size="sm"
                        :disabled="busy"
                        title="Hide it until it changes"
                        @click="emit('act', 'ignore')"
                        >Ignore</Button
                    >
                </div>
            </template>
        </div>
    </article>
</template>
