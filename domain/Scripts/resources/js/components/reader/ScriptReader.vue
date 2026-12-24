<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Select from "@components/form/Select.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { compile, format } from "@generated/routes/scripts";
import type { ScriptCompilationData, ScriptCompilationPage } from "@generated/types/scripts";
import { pageComponent } from "@layouts/pageComponents";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { COLOR_SCHEME_CHOICE, colorSchemes } from "@shared/colorSchemes";
import { useHistoryScope } from "@shared/scopedHistoryKey";
import { translate } from "@shared/translate";
import { useStoredChoice } from "@shared/useStoredChoice";
import { useScriptEditor } from "../../composables/useScriptEditor";
import { useScriptWorkingCopy } from "../../composables/useScriptWorkingCopy";
import { startingCopyOf } from "../../scriptDrafts";
import ScriptNotice from "../feedback/ScriptNotice.vue";
import EmptyScript from "./EmptyScript.vue";

/**
 * A script beside the scripts list, as an editor: its working copy, kept and checked as it is typed, the Save that
 * makes it run, and beside it the panel the page opened, whose tab and component any domain adds.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const props = defineProps<Pick<ScriptCompilationPage, "reader" | "vocabulary" | "script" | "compilation" | "panel">>();

const COMPILE_AFTER_MS = 600;

const EXAMPLE = `USE Journal.Agents.Hooks

GLOBAL SCOPE Journal.Actors.Scope.Agent

ON StopRequested AS hook
  IF hook.closingWords IS EMPTY
    SEND "Say in one line what you did."
  END
END
`;

const SCHEME_CHOICES = colorSchemes.map((choice) => ({ value: choice.key, label: choice.label }));

// ----------[ State ]----------

const isFormatting = ref(false);
const checked = ref<ScriptCompilationData | null>(null);
let compileTimer: ReturnType<typeof setTimeout> | null = null;

// ----------[ Computed ]----------

const shownCompilation = computed(() => checked.value ?? props.compilation);
const problems = computed(() => shownCompilation.value.problems);
const problemCount = computed(() => problems.value.length);

// ----------[ Composables ]----------

const schemeKey = useStoredChoice(
    COLOR_SCHEME_CHOICE,
    colorSchemes.map((scheme) => scheme.key),
);

const flowPosition = useStoredChoice("script-flow-position", ["beside", "large"]);

const start = startingCopyOf(useHistoryScope().value, props.script.id, props.script.source);

const editor = useScriptEditor({
    startText: start.text,
    vocabulary: props.vocabulary,
    problems,
    onSave: save,
    onChange: checkTyped,
});

const copy = useScriptWorkingCopy(() => props.script, start, editor);

const { host, cursor, isEmpty } = editor;
const { isSaving, isChanged, offeredText, taken, takeOver } = copy;

// ----------[ Shown ]----------

const status = computed(() => {
    if (problemCount.value > 0) return { text: problemCountText(), look: "text-danger" };

    if (!copy.isKeptHere.value) {
        return { text: translate("scripts.frontend.reader.not_kept_here"), look: "text-danger" };
    }

    if (isChanged.value) return { text: translate("scripts.frontend.reader.not_saved_yet"), look: "text-text-3" };

    return { text: translate("scripts.frontend.reader.saved"), look: "text-tone-good" };
});

const scheme = computed(() => colorSchemes.find((candidate) => candidate.key === schemeKey.value));
const isFlowLarge = computed(() => props.panel.openKey === "flow" && flowPosition.value === "large");

const takenLines = computed(() => {
    if (taken.value === null) return "";

    const { from, to } = taken.value;

    return from === to
        ? translate("scripts.frontend.reader.line_was_just_changed", { from })
        : translate("scripts.frontend.reader.lines_to_were_just", { from, to });
});

// ----------[ Lifecycle ]----------

onBeforeUnmount(stopWaiting);

// ----------[ Methods ]----------

function checkTyped(): void {
    if (!copy.keepTyped()) return;

    stopWaiting();
    compileTimer = setTimeout(() => compileText(), COMPILE_AFTER_MS);
}

function stopWaiting(): void {
    if (compileTimer !== null) clearTimeout(compileTimer);
    compileTimer = null;
}

function compileText(onSuccess: () => void = () => {}): void {
    stopWaiting();
    copy.keep();

    useForm({ text: editor.text.value }).post(compile.url(), {
        preserveScroll: true,
        preserveState: true,
        only: [],
        onSuccess: (page) => {
            checked.value = page.flash.scriptCompilation as ScriptCompilationData;
            onSuccess();
        },
    });
}

function undoTaken(): void {
    copy.undoTaken();
    compileText();
}

function problemCountText(): string {
    if (problemCount.value === 1) return translate("scripts.frontend.reader.one_problem");

    return translate("scripts.frontend.reader.problems.count", { count: problemCount.value });
}

function save(): boolean {
    const firstProblem = problems.value[0];

    if (firstProblem) {
        void goToLine(firstProblem.line);

        return true;
    }

    if (compileTimer !== null) {
        compileText(store);

        return true;
    }

    store();

    return true;
}

function store(): void {
    if (problemCount.value > 0 || !isChanged.value || isEmpty.value) return;

    copy.save(() => (checked.value = null));
}

function formatText(): void {
    const sentText = editor.text.value;

    isFormatting.value = true;
    useForm({ text: sentText }).post(format.url(props.script.id), {
        only: [],
        preserveScroll: true,
        preserveState: true,
        onSuccess: (page) => {
            if (editor.text.value === sentText) editor.replaceText(page.flash.scriptText as string);
        },
        onFinish: () => (isFormatting.value = false),
    });
}

async function goToLine(line: number): Promise<void> {
    if (!editor.hasLine(line)) return;

    if (isFlowLarge.value) {
        flowPosition.value = "beside";
        await nextTick();
    }

    editor.goToLine(line);
}
</script>

<template>
    <RecordReader :reader="reader" fills>
        <template #headerActions>
            <span
                class="inline-flex items-center gap-1.5 text-small"
                :class="status.look"
                role="status"
                data-script-status
            >
                <span class="size-1.75 rounded-full bg-current" aria-hidden="true" />
                {{ status.text }}
            </span>
            <PrimaryButton
                :pending="isSaving"
                :disabled="problemCount === 0 && (!isChanged || isEmpty)"
                data-script-save
                @click="save"
            >
                {{ translate("core.frontend.words.save") }}
            </PrimaryButton>
        </template>
        <PagePanelLayout :panel="panel" :is-panel-alone="isFlowLarge" data-script-editor>
            <section
                class="flex min-h-0 min-w-0 flex-1 flex-col"
                :aria-label="translate('scripts.frontend.reader.script')"
            >
                <template v-if="offeredText">
                    <ScriptNotice
                        :text="translate('scripts.frontend.reader.this_script_was_changed')"
                        data-script-offered
                    >
                        <SecondaryButton size="small" data-script-take-over @click="takeOver(offeredText)">
                            {{ translate("scripts.frontend.reader.take_that_version") }}
                        </SecondaryButton>
                    </ScriptNotice>
                </template>
                <template v-if="compilation.scopeNotice">
                    <ScriptNotice :text="compilation.scopeNotice" data-script-scope-notice />
                </template>
                <template v-if="taken">
                    <ScriptNotice :text="takenLines" data-script-taken>
                        <SecondaryButton size="small" data-script-undo @click="undoTaken">
                            {{ translate("scripts.frontend.reader.undo") }}
                        </SecondaryButton>
                    </ScriptNotice>
                </template>
                <CaptionBar :caption="translate('scripts.frontend.reader.editor')" edge="top" data-script-editor-bar>
                    <Select
                        v-model="schemeKey"
                        class="w-36"
                        :options="SCHEME_CHOICES"
                        :aria-label="translate('scripts.frontend.reader.colours_of_the_editor')"
                        narrow
                        size="small"
                        data-script-colours
                    />
                    <RecordActions :reader="reader" has-page-primary>
                        <SecondaryButton size="small" :pending="isFormatting" data-script-format @click="formatText">
                            {{ translate("scripts.frontend.reader.format") }}
                        </SecondaryButton>
                    </RecordActions>
                </CaptionBar>
                <div
                    class="relative flex min-h-0 flex-1 flex-col overflow-hidden bg-bg"
                    :style="scheme?.variables"
                    :data-script-colors="schemeKey"
                >
                    <div
                        ref="host"
                        data-native-menu
                        class="script-source min-h-0 flex-1 overflow-hidden font-mono text-small"
                    />
                    <template v-if="isEmpty">
                        <EmptyScript @write-example="editor.insertAtStart(EXAMPLE)" />
                    </template>
                    <footer
                        class="flex h-7 flex-none items-center gap-3.5 border-t border-line bg-bg-2 px-4 text-badge whitespace-nowrap text-text-3"
                    >
                        <span class="flex-1 tabular-nums" data-script-cursor>
                            {{
                                translate("scripts.frontend.reader.ln_col", {
                                    line: cursor.line,
                                    column: cursor.column,
                                })
                            }}
                        </span>
                        <span>{{ translate("scripts.frontend.reader.ctrl_space_completes") }}</span>
                        <span>{{ translate("scripts.frontend.reader.checks_as_you_type") }}</span>
                    </footer>
                </div>
            </section>
            <template v-if="panel.component" #panel>
                <component
                    :is="pageComponent(panel.component)"
                    v-bind="{ ...$attrs, script, compilation: shownCompilation, isLarge: isFlowLarge }"
                    @line="goToLine"
                    @large="(isLarge: boolean) => (flowPosition = isLarge ? 'large' : 'beside')"
                />
            </template>
        </PagePanelLayout>
    </RecordReader>
</template>

<style scoped src="./scriptSource.css" />
