<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, nextTick, useTemplateRef } from "vue";
import Button from "@/components/library/Button.vue";
import Dialog from "@/components/library/Dialog.vue";
import Spinner from "@/components/library/Spinner.vue";
import Toggle from "@/components/library/Toggle.vue";
import type { ProblemRowData, ProblemSeverity } from "@/types/generated";
import ProblemHelpPicker from "./ProblemHelpPicker.vue";
import ProblemPill from "./ProblemPill.vue";
import ProblemRow from "./ProblemRow.vue";
import type { ProblemHelpChoice, ProblemHistory } from "./problemTypes";
import { useProblems } from "./useProblems";

/**
 * Problems for the owner: the pill, and the console it opens, newest first, the filters above three open problems, Fix
 * all for what the journal can fix now, then the collapsed Cleared, Fixed for you and Ignored groups in the same
 * scroll, one open at a time; the Fix known problems myself switch in its bottom.
 */
const problems = useProblems();
const {
    summary,
    console: open,
    history,
    candidates,
    opened,
    picking,
    notice,
    pulse,
    ping,
    error,
    busy,
    conversationUrl,
} = problems;
const rows = useTemplateRef<HTMLElement>("rows");
const heading = useTemplateRef<HTMLElement>("heading");

const total = computed(() => (summary.value?.errors ?? 0) + (summary.value?.warnings ?? 0));
const groups = computed<{ value: ProblemHistory["section"]; label: string; count: number }[]>(() => [
    { value: "cleared", label: "Cleared", count: summary.value?.cleared ?? 0 },
    { value: "fixed", label: "Fixed for you", count: summary.value?.fixed ?? 0 },
    { value: "ignored", label: "Ignored", count: summary.value?.ignored ?? 0 },
]);

function select(severity?: ProblemSeverity): void {
    problems.read({ severity });
}

function toggle(section: ProblemHistory["section"]): void {
    problems.readHistory(problems.historyView.value?.section === section ? undefined : { section });
}

/**
 * Reads the console's page that starts at the cursor, under its severity filter.
 */
function readPage(cursor: string): void {
    problems.read({ severity: open.value?.severity ?? undefined, cursor });
}

function isTyping(target: HTMLElement): boolean {
    return target.closest("input, textarea, select, [contenteditable]") !== null;
}

function move(event: KeyboardEvent): void {
    const isArrow = event.key === "ArrowUp" || event.key === "ArrowDown";

    if (!rows.value || picking.value || !(event.target instanceof HTMLElement)) {
        return;
    }

    if (isTyping(event.target) || !isArrow) {
        return;
    }

    const shown = [...rows.value.querySelectorAll<HTMLElement>("[data-problem-row]")];

    if (!shown.length) return;

    const current = event.target.closest<HTMLElement>("[data-problem-row]");
    const index = current ? shown.indexOf(current) : -1;
    const next = index < 0 || event.key === "ArrowDown" ? index + 1 : index - 1;
    event.preventDefault();
    shown[(next + shown.length) % shown.length].focus();
}

function pick(row: ProblemRowData): void {
    problems.pick(row);
}

/**
 * The picker closes first; once the console is no longer inert the focus returns to the asking row's button, or
 * to the heading when that row has gone.
 */
async function closePicker(): Promise<void> {
    const asked = picking.value?.id;
    problems.closePicker();
    await nextTick();
    const row = rows.value?.querySelector<HTMLElement>(`[data-problem-id="${asked}"] [data-ask-help]`);
    (row ?? heading.value)?.focus();
}

function ask(choice: ProblemHelpChoice, note: string): void {
    problems.ask(choice, note);
}
</script>

<template>
    <template v-if="summary">
        <ProblemPill :summary="summary" :pulse="pulse" :notice="notice" :ping="ping" @open="problems.show()" />
        <Dialog
            :open="opened"
            :suspended="!!picking"
            title="Problems"
            size="lg"
            placement="top-64"
            mobile-sheet
            @close="problems.hide()"
        >
            <div class="space-y-3" @keydown="move">
                <div class="flex items-center gap-2">
                    <span ref="heading" tabindex="-1" class="flex-1 text-small text-text-3">
                        {{ total ? `${total} open · newest first` : "none open"
                        }}<template v-if="summary.fixing"> · {{ summary.fixing }} fixing</template>
                    </span>
                    <template v-if="summary.fixable > 1">
                        <Button size="sm" variant="bordered" :disabled="busy" @click="problems.act('fix-all')">
                            Fix all {{ summary.fixable }}
                        </Button>
                    </template>
                </div>
                <template v-if="total > 3 && open">
                    <div class="flex gap-1" role="group" aria-label="Severity">
                        <Button size="sm" :pressed="!open.severity" @click="select()">All {{ total }}</Button>
                        <Button size="sm" :pressed="open.severity === 'error'" @click="select('error')"
                            >Errors {{ summary.errors }}</Button
                        >
                        <Button size="sm" :pressed="open.severity === 'warning'" @click="select('warning')"
                            >Warnings {{ summary.warnings }}</Button
                        >
                    </div>
                </template>
                <template v-if="error && !picking">
                    <p role="alert" class="m-0 text-small text-danger">
                        {{ error }}
                    </p>
                </template>
                <template v-if="conversationUrl">
                    <Link :href="conversationUrl" class="text-small">Open the chat</Link>
                </template>
                <template v-if="!open">
                    <p role="status" class="m-0 flex items-center gap-2 text-small text-text-3">
                        <Spinner /> Reading problems
                    </p>
                </template>
                <template v-else>
                    <div ref="rows">
                        <template v-if="!open.rows.length && open.severity">
                            <p class="m-0 py-6 text-center text-small text-text-3">
                                No {{ open.severity === "error" ? "errors" : "warnings" }}. All shows the
                                {{ total }} open.
                            </p>
                        </template>
                        <template v-else-if="!open.rows.length">
                            <p class="m-0 py-6 text-center text-small text-text-3">
                                <b class="block text-card font-medium text-text">{{
                                    summary.cleared || summary.fixed ? "All clear" : "No problems"
                                }}</b>
                                Every host reaches the journal and runs its release, and nothing else needs your
                                attention.
                            </p>
                        </template>
                        <template v-for="problem in open.rows" :key="problem.id">
                            <div :data-problem-id="problem.id">
                                <ProblemRow
                                    :problem="problem"
                                    :section="open.section"
                                    :busy="busy"
                                    @act="problems.act($event, problem)"
                                    @help="pick(problem)"
                                />
                            </div>
                        </template>
                        <template v-if="open.previous || open.next">
                            <div class="flex gap-2">
                                <template v-if="open.previous">
                                    <Button size="sm" @click="readPage(open.previous)">Back</Button>
                                </template>
                                <template v-if="open.next">
                                    <Button size="sm" @click="readPage(open.next)">More</Button>
                                </template>
                            </div>
                        </template>
                        <template v-for="group in groups" :key="group.value">
                            <section>
                                <template v-if="group.count">
                                    <Button
                                        variant="bare"
                                        class="flex w-full justify-start border-t border-border py-2.5 text-left text-group font-semibold uppercase tracking-wide text-text-4"
                                        :aria-expanded="problems.historyView.value?.section === group.value"
                                        :data-problem-group="group.value"
                                        @click="toggle(group.value)"
                                    >
                                        {{ group.label }} · {{ group.count }}
                                    </Button>
                                    <template v-if="problems.historyView.value?.section === group.value">
                                        <template v-if="!history">
                                            <p role="status" class="m-0 flex items-center gap-2 text-small text-text-3">
                                                <Spinner /> Reading {{ group.label }}
                                            </p>
                                        </template>
                                        <template v-else>
                                            <template v-if="group.value === 'fixed'">
                                                <p class="m-0 text-meta text-text-3">
                                                    {{ problems.historyView.value?.older ? "Earlier" : "Today" }}
                                                </p>
                                            </template>
                                            <template v-for="problem in history.rows" :key="problem.id">
                                                <div :data-problem-id="problem.id">
                                                    <ProblemRow
                                                        :problem="problem"
                                                        :section="history.section"
                                                        :busy="busy"
                                                        @act="problems.act($event, problem)"
                                                    />
                                                </div>
                                            </template>
                                            <div class="flex gap-2 pb-3">
                                                <template v-if="history.previous">
                                                    <Button
                                                        size="sm"
                                                        @click="
                                                            problems.readHistory({
                                                                ...problems.historyView.value!,
                                                                cursor: history.previous,
                                                            })
                                                        "
                                                        >Back</Button
                                                    >
                                                </template>
                                                <template v-if="history.next">
                                                    <Button
                                                        size="sm"
                                                        @click="
                                                            problems.readHistory({
                                                                ...problems.historyView.value!,
                                                                cursor: history.next,
                                                            })
                                                        "
                                                        >More</Button
                                                    >
                                                </template>
                                                <template
                                                    v-if="group.value === 'fixed' && !problems.historyView.value?.older"
                                                >
                                                    <Button
                                                        size="sm"
                                                        @click="problems.readHistory({ section: 'fixed', older: true })"
                                                        >Earlier fixes</Button
                                                    >
                                                </template>
                                                <template v-if="group.value === 'ignored'">
                                                    <Button size="sm" :disabled="busy" @click="problems.act('show-all')"
                                                        >Show them again</Button
                                                    >
                                                </template>
                                            </div>
                                        </template>
                                    </template>
                                </template>
                            </section>
                        </template>
                    </div>
                </template>
            </div>
            <template #footer>
                <div class="flex flex-1 items-center gap-2 text-meta text-text-3">
                    <label class="flex cursor-pointer items-center gap-2 text-small text-text-2">
                        <Toggle
                            :model-value="summary.isAutoFixed"
                            label="Fix known problems myself"
                            :disabled="busy"
                            @update:model-value="problems.setAuto"
                        />
                        Fix known problems myself
                    </label>
                    <template v-if="summary.ruleCount">
                        <span>· {{ summary.ruleCount }} auto-fix {{ summary.ruleCount === 1 ? "rule" : "rules" }}</span>
                    </template>
                    <span class="ml-auto hidden min-[760px]:inline">↑ ↓ move · Esc closes</span>
                </div>
            </template>
        </Dialog>
        <template v-if="picking">
            <ProblemHelpPicker
                :key="picking.id"
                :problem="picking"
                :page="candidates"
                :busy="busy"
                :error="error"
                @read="problems.readPicker"
                @close="closePicker"
                @send="ask"
            />
        </template>
    </template>
</template>
