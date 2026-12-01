<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref, useTemplateRef } from "vue";
import Button from "@/components/library/Button.vue";
import Icon from "@/components/library/Icon.vue";
import Spinner from "@/components/library/Spinner.vue";
import { focusAfterRender } from "@/library/focus";
import type { ProblemAction, ProblemRowData, ProblemSection } from "@/types/generated";

/**
 * One problem in the console, by interpolation only: its title, source and since; an open one with why, what to do, its
 * command, where it was handed for help, and its actions (Fix and Auto-fix only with a remedy, a confirmation that
 * takes Escape first); a Fixing one with its spinner; a closed one with what was done and when.
 */
const props = defineProps<{
    problem: ProblemRowData;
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
const confirming = ref(false);
const copied = ref("");
const autoFixButton = useTemplateRef<InstanceType<typeof Button>>("autoFixButton");
const clock = new Intl.DateTimeFormat(undefined, {
    dateStyle: "short",
    timeStyle: "short",
});

async function copy(): Promise<void> {
    if (!props.problem.command) {
        return;
    }

    try {
        await navigator.clipboard.writeText(props.problem.command);
        copied.value = "Copied the command";
    } catch {
        copied.value = "Select the command to copy it.";
    }
}

async function cancelAutoFix(): Promise<void> {
    confirming.value = false;
    await focusAfterRender(autoFixButton);
}

function isAutoFixed(): void {
    confirming.value = false;
    emit("act", "auto-fix");
}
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
                <template v-if="section === 'ignored'">
                    <Button size="sm" :disabled="busy" @click="emit('act', 'show')">Show again</Button>
                </template>
            </p>
            <template v-if="problem.closedAt">
                <template v-if="problem.repairAction">
                    <p class="m-0 text-small text-text-2">
                        {{ problem.repairAction
                        }}<template v-if="problem.repairTrigger">
                            ·
                            {{
                                problem.repairTrigger === "owner" ? "you pressed Fix" : "Fix known problems myself"
                            }}</template
                        >
                    </p>
                </template>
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
                    {{ problem.repairFailure || problem.reason }}
                </p>
                <template v-if="problem.unavailableReason">
                    <p class="m-0 text-small text-text-2">
                        {{ problem.unavailableReason }}
                    </p>
                </template>
                <div class="text-small text-text">
                    <span class="block text-meta text-text-3">{{
                        problem.remedy ? "What to do · Fix does it for you" : "What to do"
                    }}</span>
                    {{ problem.advice }}
                    <template v-if="problem.command">
                        <pre
                            class="mt-1.5 overflow-x-auto whitespace-pre-wrap break-all rounded-field border border-border bg-code px-2 py-1.5 font-mono text-[11px]"
                            >{{ problem.command }}</pre
                        >
                    </template>
                </div>
                <template v-if="problem.conversationUrl && problem.recipient">
                    <p class="m-0 text-meta text-text" role="status">
                        {{
                            problem.isRecipientRead
                                ? `${problem.recipient} is looking at it`
                                : `Sent to ${problem.recipient}`
                        }}
                        · <Link :href="problem.conversationUrl">open its chat</Link>
                    </p>
                </template>
                <template v-if="problem.status === 'fixing' || problem.status === 'queued'">
                    <p role="status" class="m-0 flex items-center gap-2 text-small text-text-2"><Spinner /> Fixing…</p>
                </template>
                <template v-else-if="confirming">
                    <div
                        role="group"
                        aria-label="Auto-fix"
                        class="rounded-field border border-border-2 bg-bg p-3 text-small"
                        @keydown.esc.stop="cancelAutoFix"
                    >
                        <p class="m-0">
                            From now on the journal fixes this type of problem without asking and lists it under Fixed
                            for you. It fixes this one now too.
                        </p>
                        <div class="mt-2 flex gap-2">
                            <Button
                                size="sm"
                                variant="primary"
                                :disabled="busy"
                                data-auto-fix-confirm
                                @click="isAutoFixed"
                                >Auto-fix from now on</Button
                            >
                            <Button size="sm" @click="cancelAutoFix">Cancel</Button>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <div class="flex flex-wrap gap-1.5">
                        <template v-if="problem.remedy">
                            <Button
                                size="sm"
                                variant="primary"
                                :disabled="busy"
                                :title="problem.remedy"
                                @click="emit('act', 'fix')"
                                >Fix</Button
                            >
                        </template>
                        <template v-if="problem.remedy">
                            <Button
                                ref="autoFixButton"
                                size="sm"
                                variant="bordered"
                                :disabled="busy"
                                data-auto-fix
                                @click="confirming = true"
                                >Auto-fix</Button
                            >
                        </template>
                        <template v-if="problem.command">
                            <Button size="sm" variant="bordered" @click="copy">Copy the command</Button>
                        </template>
                        <template v-if="problem.hostsUrl">
                            <Link :href="problem.hostsUrl">Open Hosts</Link>
                        </template>
                        <template v-if="problem.hasHelp">
                            <Button
                                size="sm"
                                variant="bordered"
                                :disabled="busy || !!problem.conversationUrl"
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
                        <span role="status" class="text-meta text-text-3">{{ copied }}</span>
                    </div>
                </template>
            </template>
        </div>
    </article>
</template>
