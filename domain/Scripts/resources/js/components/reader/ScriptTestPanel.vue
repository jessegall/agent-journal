<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import type { ScriptTestPanelData } from "@generated/types/scripts";

/**
 * The editor's Test tab: the cases of a test run, each with what the script gave and what it had to give, a choice of
 * earlier runs, and the same cases run again on the working copy as it is now.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ test?: ScriptTestPanelData | null }>();
const emit = defineEmits<{ line: [line: number] }>();

const isRunning = ref(false);

function choose(runId: string | null): void {
    router.reload({ only: ["test"], data: { testRun: runId ?? undefined }, preserveErrors: true });
}

function repeat(): void {
    if (!props.test) return;

    isRunning.value = true;
    router.post(
        props.test.repeatHref,
        {},
        {
            only: ["test"],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => (isRunning.value = false),
        },
    );
}
</script>

<template>
    <template v-if="test">
        <section class="flex min-h-0 flex-1 flex-col" data-script-test>
            <header class="flex flex-col gap-1 border-b border-line px-4 py-3">
                <div class="flex items-center gap-2">
                    <h3 class="min-w-0 flex-1 truncate text-body font-semibold">{{ test.title }}</h3>
                    <span class="text-small text-tone-good" data-script-test-passed>{{ test.passedLabel }}</span>
                    <template v-if="test.failedLabel !== ''"
                        ><span class="text-small text-danger" data-script-test-failed>{{
                            test.failedLabel
                        }}</span></template
                    >
                    <Select
                        :model-value="test.runId"
                        :options="test.runs"
                        aria-label="Test run"
                        @update:model-value="choose"
                    />
                </div>
                <p class="text-badge text-text-3">{{ test.line }}</p>
            </header>
            <ol class="min-h-0 flex-1 overflow-auto">
                <template v-for="(item, index) in test.items" :key="index">
                    <li
                        class="flex items-start gap-2.5 border-b border-line px-4 py-2.5 text-small last:border-b-0"
                        :data-script-test-case="item.hasPassed ? 'passed' : 'failed'"
                    >
                        <span
                            role="img"
                            :aria-label="item.resultLabel"
                            class="mt-px flex-none"
                            :class="item.hasPassed ? 'text-tone-good' : 'text-danger'"
                        >
                            <Icon :name="item.hasPassed ? 'tick' : 'close'" :size="14" />
                        </span>
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <p class="flex flex-wrap items-baseline gap-1.5">
                                <span class="font-mono font-semibold">{{ item.trigger }}</span>
                                <span class="text-text-2">{{ item.situation }}</span>
                            </p>
                            <p class="break-words"><span class="text-text-3">Got</span> {{ item.given }}</p>
                            <p class="break-words"><span class="text-text-3">Expected</span> {{ item.expected }}</p>
                            <template v-if="item.commands !== ''"
                                ><p class="break-words text-badge text-text-3">
                                    Noted, not run: {{ item.commands }}
                                </p></template
                            >
                        </div>
                        <template v-for="line in item.lines" :key="line"
                            ><Button variant="bordered" size="small" @click="emit('line', line)">
                                Line {{ line }}
                            </Button></template
                        >
                    </li>
                </template>
            </ol>
            <footer class="flex items-center gap-2 border-t border-line px-4 py-2.5 text-badge text-text-3">
                <span class="flex-1">{{ test.note }}</span>
                <Button variant="bordered" size="small" :pending="isRunning" data-script-test-repeat @click="repeat">{{
                    test.repeatLabel
                }}</Button>
            </footer>
        </section>
    </template>
    <template v-else>
        <p class="p-4 text-small text-text-2" data-script-test-empty>
            No test run yet. An agent makes one: ask it to test this script.
        </p>
    </template>
</template>
