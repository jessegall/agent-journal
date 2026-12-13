<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Select from "@components/form/Select.vue";
import ScriptTestCases from "./ScriptTestCases.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ScriptTestPanelData } from "@generated/types/scripts";
import { translate } from "@shared/translate";

/**
 * The editor's Test tab: the cases of a test run, each with what the script gave and what it had to give, a choice of
 * earlier runs, and the same cases run again on the working copy as it is now.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    test?: ScriptTestPanelData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    line: [line: number];
}>();

// ----------[ State ]----------

const isRunning = ref(false);

// ----------[ Methods ]----------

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
                    <template v-if="test.failedLabel !== ''">
                        <span class="text-small text-danger" data-script-test-failed>{{ test.failedLabel }}</span>
                    </template>
                    <Select
                        :model-value="test.runId"
                        :options="test.runs"
                        :aria-label="translate('scripts.frontend.reader.test_panel.test_run')"
                        @update:model-value="choose"
                    />
                </div>
                <p class="text-badge text-text-3">{{ test.line }}</p>
            </header>
            <ScriptTestCases :test="test" @line="emit('line', $event)" />
            <footer class="flex items-center gap-2 border-t border-line px-4 py-2.5 text-badge text-text-3">
                <span class="flex-1">{{ test.note }}</span>
                <SecondaryButton size="small" :pending="isRunning" data-script-test-repeat @click="repeat">
                    {{ test.repeatLabel }}
                </SecondaryButton>
            </footer>
        </section>
    </template>
    <template v-else>
        <p class="p-4 text-small text-text-2" data-script-test-empty>
            {{ translate("scripts.frontend.reader.test_panel.no_test_run_yet") }}
        </p>
    </template>
</template>
