<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import Select from "@components/form/Select.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import RecordActions from "@components/reader/RecordActions.vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { partsOf, shownRecordOf, type RecordParts } from "@components/reader/shownRecord";
import { format } from "@generated/routes/scripts";
import type { ScriptCompilationPage } from "@generated/types/scripts";
import { pageComponent } from "@layouts/pageComponents";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { useAppContext } from "@/framework/appContext";
import { saveCodeTheme } from "@shared/codeTheme";
import { colorSchemes } from "@shared/colorSchemes";
import { translate } from "@shared/translate";
import { useStoredChoice } from "@shared/useStoredChoice";
import { useScriptCheck } from "../../composables/useScriptCheck";
import { useScriptEditor } from "../../composables/useScriptEditor";
import { useUnsavedScript } from "../../composables/useUnsavedScript";
import { useStartingCopy } from "../../composables/useStartingCopy";
import ScriptNotices from "../feedback/ScriptNotices.vue";
import ScriptStatus from "../feedback/ScriptStatus.vue";
import EmptyScript from "./EmptyScript.vue";

/**
 * A script beside the scripts list, as an editor: its text, checked as it is typed and kept until it is saved, the Save
 * that makes it run, and beside it the panel the page opened, whose tab and component any domain adds.
 */

// ----------[ Setup ]----------

const props = defineProps<
    RecordParts & Pick<ScriptCompilationPage, "reader" | "vocabulary" | "script" | "compilation" | "panel">
>();

defineOptions({
    inheritAttrs: false,
});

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

// ----------[ Composables ]----------

const {
    compilation: shownCompilation,
    problems,
    ...checking
} = useScriptCheck({
    given: () => props.compilation,
    text: () => editor.text.value,
    onCheck: () => copy.keep(),
});

const { installation } = useAppContext();

const flowPosition = useStoredChoice("script-flow-position", ["beside", "large"]);
const start = useStartingCopy(props.script);

const editor = useScriptEditor({
    startText: start.text,
    vocabulary: props.vocabulary,
    problems: () => problems.value,
    onSave: save,
    onChange: checkTyped,
});

const copy = useUnsavedScript(() => props.script, start, editor);
const { cursor, isEmpty, text: typedText } = editor;
const { isSaving, isChanged, isKeptHere, offeredText, taken, takeOver } = copy;

// ----------[ Computed ]----------

const record = computed(() => shownRecordOf(props.reader, props));
const problemCount = computed(() => problems.value.length);
const isUnsavable = computed(() => !isChanged.value || isEmpty.value);
const schemeKey = computed({
    get: () => installation.value.codeTheme,
    set: saveCodeTheme,
});
const scheme = computed(() => colorSchemes.find((candidate) => candidate.key === schemeKey.value));
const isFlowLarge = computed(() => props.panel.openKey === "flow" && flowPosition.value === "large");

// ----------[ Methods ]----------

function checkTyped(): void {
    if (copy.keepTyped()) checking.checkSoon();
}

function undoTaken(): void {
    copy.undoTaken();
    checking.check();
}

function save(): boolean {
    const firstProblem = problems.value[0];

    if (firstProblem) {
        void goToLine(firstProblem.line);

        return true;
    }

    if (checking.isWaiting()) {
        checking.check(store);

        return true;
    }

    store();

    return true;
}

function store(): void {
    if (problemCount.value > 0 || isUnsavable.value) return;

    copy.save(checking.forget);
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
    <RecordReader :reader="reader" v-bind="partsOf(props)" fills>
        <template #headerActions>
            <ScriptStatus :problem-count="problemCount" :is-kept-here="isKeptHere" :is-changed="isChanged" />
            <PrimaryButton
                :pending="isSaving"
                :disabled="problemCount === 0 && isUnsavable"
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
                <ScriptNotices
                    :offered-text="offeredText"
                    :scope-notice="compilation.scopeNotice"
                    :taken="taken"
                    @take-over="takeOver"
                    @undo="undoTaken"
                />
                <CaptionBar :caption="translate('scripts.frontend.reader.editor')" edge="top" data-script-editor-bar>
                    <Select
                        v-model="schemeKey"
                        class="w-36"
                        :options="SCHEME_CHOICES"
                        :aria-label="translate('scripts.frontend.reader.colours')"
                        narrow
                        size="small"
                        data-script-colours
                    />
                    <RecordActions :reader="record" has-page-primary>
                        <SecondaryButton size="small" :pending="isFormatting" data-script-format @click="formatText">
                            {{ translate("scripts.frontend.reader.format") }}
                        </SecondaryButton>
                    </RecordActions>
                </CaptionBar>
                <div
                    class="relative flex min-h-0 flex-1 flex-col overflow-hidden"
                    :style="scheme?.variables"
                    :data-script-colors="schemeKey"
                >
                    <CodeLines
                        class="script-source min-h-0 flex-1 overflow-hidden"
                        is-whole
                        is-editable
                        :label="translate('scripts.frontend.reader.script')"
                        :code="typedText"
                        :extensions="editor.extensions"
                        @ready="editor.start"
                        @change="editor.follow"
                        @place="editor.place"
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
                        <span>{{ translate("scripts.frontend.reader.check_hint") }}</span>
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
