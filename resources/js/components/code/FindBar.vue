<script setup lang="ts">
import {
    closeSearchPanel,
    findNext,
    findPrevious,
    getSearchQuery,
    SearchQuery,
    setSearchQuery,
} from "@codemirror/search";
import { EditorSelection } from "@codemirror/state";
import { EditorView, runScopeHandlers } from "@codemirror/view";
import { computed, onMounted, shallowRef, useTemplateRef, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { MATCHES_MOST, matchesOf, type OpenFind } from "./codeFind";

/**
 * The find bar of a file of code, as in VS Code: the words to find with their options, which match of how many is
 * chosen, and the buttons to the one before and after. Only CodeFile uses it.
 */

// ----------[ Types ]----------

type Option = "caseSensitive" | "wholeWord" | "regexp";

// ----------[ Setup ]----------

const props = defineProps<{
    open: OpenFind;
}>();

// ----------[ State ]----------

const input = useTemplateRef<HTMLInputElement>("input");
const query = shallowRef(getSearchQuery(props.open.view.state));

// ----------[ Computed ]----------

const matches = computed(() => (props.open.texts.value < 0 ? [] : matchesOf(query.value, props.open.view.state)));

const place = computed(() => {
    if (props.open.moves.value < 0) return 0;

    const { from, to } = props.open.view.state.selection.main;

    return matches.value.findIndex((match) => match.from === from && match.to === to) + 1;
});

const count = computed(() => {
    if (matches.value.length === 0) return translate("core.frontend.code.find.no_results");

    return translate("core.frontend.code.find.count", {
        current: place.value === 0 ? "?" : place.value,
        total: matches.value.length === MATCHES_MOST ? `${MATCHES_MOST}+` : matches.value.length,
    });
});

// ----------[ Watchers ]----------

watch(
    () => props.open.moves.value,
    () => (query.value = getSearchQuery(props.open.view.state)),
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    input.value?.focus();
    input.value?.select();
});

// ----------[ Methods ]----------

function change(values: Partial<Record<Option, boolean>> & { search?: string }): void {
    const before = query.value;

    query.value = new SearchQuery({
        search: values.search ?? before.search,
        caseSensitive: values.caseSensitive ?? before.caseSensitive,
        wholeWord: values.wholeWord ?? before.wholeWord,
        regexp: values.regexp ?? before.regexp,
    });

    props.open.view.dispatch({ effects: setSearchQuery.of(query.value) });
    chooseNearest();
}

function chooseNearest(): void {
    const { view } = props.open;
    const { from } = view.state.selection.main;
    const match = matches.value.find((next) => next.from >= from) ?? matches.value[0];

    if (match === undefined) return;

    view.dispatch({
        selection: EditorSelection.single(match.from, match.to),
        effects: EditorView.scrollIntoView(match.from, { y: "center" }),
        userEvent: "select.search",
    });
}

function press(event: KeyboardEvent): void {
    if (event.key === "Enter") {
        event.preventDefault();
        (event.shiftKey ? findPrevious : findNext)(props.open.view);

        return;
    }

    if (runScopeHandlers(props.open.view, event, "search-panel")) event.preventDefault();
}
</script>

<template>
    <div class="flex items-center gap-1 p-1 font-sans" data-find-bar @keydown="press">
        <div
            class="flex min-w-0 flex-1 items-center gap-0.5 rounded-control border pr-0.5 focus-within:border-focus"
            :class="query.search !== '' && matches.length === 0 ? 'border-danger' : 'border-border-2'"
        >
            <input
                ref="input"
                class="bare-input h-6.5 min-w-0 flex-1 px-2 text-small"
                main-field="true"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                :value="query.search"
                :placeholder="translate('core.frontend.code.find.find')"
                :aria-label="translate('core.frontend.code.find.find')"
                @input="change({ search: ($event.target as HTMLInputElement).value })"
            />
            <IconButton
                icon="match-case"
                size="sm"
                :label="translate('core.frontend.code.find.match_case')"
                :pressed="query.caseSensitive"
                @click="change({ caseSensitive: !query.caseSensitive })"
            />
            <IconButton
                icon="whole-word"
                size="sm"
                :label="translate('core.frontend.code.find.whole_word')"
                :pressed="query.wholeWord"
                @click="change({ wholeWord: !query.wholeWord })"
            />
            <IconButton
                icon="regex"
                size="sm"
                :label="translate('core.frontend.code.find.regex')"
                :pressed="query.regexp"
                @click="change({ regexp: !query.regexp })"
            />
        </div>
        <span
            class="min-w-15 flex-none text-center text-[11px] whitespace-nowrap tabular-nums"
            aria-live="polite"
            data-find-count
        >
            {{ count }}
        </span>
        <IconButton
            icon="chevron-up"
            :label="translate('core.frontend.code.find.previous')"
            shortcut="Shift+Enter"
            :disabled="matches.length === 0"
            @click="findPrevious(open.view)"
        />
        <IconButton
            icon="chevron-down"
            :label="translate('core.frontend.code.find.next')"
            shortcut="Enter"
            :disabled="matches.length === 0"
            @click="findNext(open.view)"
        />
        <CloseButton
            size="xs"
            :label="translate('core.frontend.code.find.close')"
            @click="closeSearchPanel(open.view)"
        />
    </div>
</template>
