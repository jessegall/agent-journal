<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FilterButton from "@components/list/FilterButton.vue";
import { translate } from "@shared/translate";
import { useDelayedWork } from "@shared/useDelayedWork";
import { PERIOD_WORDS, periodName, unfiltered, type SearchFilterState } from "@/composables/useSpotlightSearch";
import type { SearchMatching } from "@/composables/useSpotlightSearch";
import type { SearchChatData, SearchWriterData } from "@/generated/types/core";
import SpotlightChoices from "./SpotlightChoices.vue";
import SpotlightRange from "./SpotlightRange.vue";
import type { ChoiceGroup } from "./spotlightChoices";

/**
 * The row of filters under the search box: in which chat, how the words are matched, from whom and from when. Left and
 * Right move between them, Backspace takes away a chosen one and Escape or Up goes back to the field.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    leave: [];
}>();

const filters = defineModel<SearchFilterState>({ required: true });

const SEARCH_DELAY_MS = 200;
const MATCHES: readonly SearchMatching[] = ["phrase", "all", "any"];

const MATCH_WORDS = {
    phrase: "core.frontend.spotlight.exact_phrase",
    all: "core.frontend.spotlight.all_words",
    any: "core.frontend.spotlight.any_word",
} as const;

const PERIODS = ["today", "week", "month", "custom"] as const;
const ANY_WRITER_ICONS = { person: "user", agent: "users" } as const;

// ----------[ State ]----------

const row = useTemplateRef<HTMLElement>("row");
const open = ref<"chat" | "match" | "writer" | "date" | null>(null);
const chatWords = ref("");
const writerWords = ref("");
const isCustom = ref(false);

// ----------[ Composables ]----------

const page = usePage<{ searchChats?: SearchChatData[]; searchWriters?: SearchWriterData[] }>();
const chatReading = useDelayedWork(readChats, SEARCH_DELAY_MS);
const writerReading = useDelayedWork(readWriters, SEARCH_DELAY_MS);

// ----------[ Computed ]----------

const isAnyChosen = computed(() => {
    const { chat, match, writer, date } = filters.value;

    return chat !== null || match !== "phrase" || writer !== null || date !== null;
});

const anyWriterIcon = computed(
    () => ANY_WRITER_ICONS[filters.value.writer?.value as keyof typeof ANY_WRITER_ICONS] ?? null,
);

const chosenPerson = computed(() => (anyWriterIcon.value === null ? filters.value.writer : null));
const dateText = computed(() => (filters.value.date === null ? null : periodName(filters.value.date)));

const chatGroups = computed<ChoiceGroup[]>(() => {
    const chats = page.props.searchChats ?? [];
    const choiceOf = (chat: SearchChatData, name: string, note: string | null) => ({
        key: chat.value,
        name,
        note,
        person: chat.agent ?? chat.label,
        mark: chat.mark,
        isChosen: filters.value.chat?.value === chat.value,
    });
    const current = chats.filter((chat) => chat.isOpen);
    const others = chats.filter((chat) => !chat.isOpen);
    const thisChat = translate("core.frontend.spotlight.this_chat");

    return [
        { title: null, choices: current.map((chat) => choiceOf(chat, thisChat, chat.label)) },
        { title: null, choices: others.map((chat) => choiceOf(chat, chat.label, chat.agent)) },
    ].filter((group) => group.choices.length > 0);
});

const matchGroups = computed<ChoiceGroup[]>(() => [
    {
        title: null,
        choices: MATCHES.map((match) => ({
            key: match,
            name: translate(MATCH_WORDS[match]),
            isChosen: filters.value.match === match,
        })),
    },
]);

const writerGroups = computed<ChoiceGroup[]>(() => {
    const writers = page.props.searchWriters ?? [];
    const chosen = filters.value.writer?.value;
    const choiceOf = (writer: SearchWriterData) => ({
        key: writer.value,
        name: writer.name,
        note: writer.isViewer ? translate("core.frontend.spotlight.you") : writer.chat,
        person: writer.name,
        mark: writer.mark,
        isChosen: chosen === writer.value,
    });
    const any = [
        { key: "person", name: translate("core.frontend.spotlight.any_person"), icon: ANY_WRITER_ICONS.person },
        { key: "agent", name: translate("core.frontend.spotlight.any_agent"), icon: ANY_WRITER_ICONS.agent },
    ];

    return [
        {
            title: null,
            choices:
                writerWords.value === "" ? any.map((choice) => ({ ...choice, isChosen: chosen === choice.key })) : [],
        },
        {
            title: translate("core.frontend.spotlight.people"),
            choices: writers.filter((writer) => !writer.isAgent).map(choiceOf),
        },
        {
            title: translate("core.frontend.spotlight.agents"),
            choices: writers.filter((writer) => writer.isAgent).map(choiceOf),
        },
    ].filter((group) => group.choices.length > 0);
});

const dateGroups = computed<ChoiceGroup[]>(() => [
    {
        title: null,
        choices: PERIODS.map((period) => ({
            key: period,
            name: translate(PERIOD_WORDS[period]),
            isChosen: isCustom.value ? period === "custom" : filters.value.date?.type === period,
        })),
    },
]);

const custom = computed(() =>
    filters.value.date?.type === "custom" ? filters.value.date : { type: "custom" as const, start: "", end: "" },
);

// ----------[ Methods ]----------

function focusFirst(): void {
    buttons()[0]?.focus();
}

function buttons(): HTMLElement[] {
    return Array.from(row.value?.querySelectorAll<HTMLElement>("[data-filter]") ?? []);
}

function set(changes: Partial<SearchFilterState>): void {
    filters.value = { ...filters.value, ...changes };
}

function opened(name: "chat" | "match" | "writer" | "date", isOpen: boolean): void {
    open.value = isOpen ? name : null;

    if (!isOpen) return;

    if (name === "chat") {
        chatWords.value = "";
        readChats();
    }

    if (name === "writer") {
        writerWords.value = "";
        readWriters();
    }

    if (name === "date") isCustom.value = filters.value.date?.type === "custom";
}

function readChats(): void {
    readList("searchChats", { chatWords: chatWords.value });
}

function readWriters(): void {
    readList("searchWriters", { writerWords: writerWords.value });
}

function readList(prop: string, data: Record<string, string>): void {
    router.reload({ only: [prop], data, preserveUrl: true, preserveErrors: true, showProgress: false });
}

function typeChats(words: string): void {
    chatWords.value = words;
    chatReading.askFor();
}

function typeWriters(words: string): void {
    writerWords.value = words;
    writerReading.askFor();
}

function chooseChat(value: string): void {
    const chat = page.props.searchChats?.find((found) => found.value === value);

    if (chat) set({ chat: { value, label: chat.label } });

    open.value = null;
}

function chooseMatch(match: string): void {
    set({ match: match as SearchMatching });
    open.value = null;
}

function chooseWriter(value: string): void {
    const writer = page.props.searchWriters?.find((found) => found.value === value);
    const names: Record<string, string> = {
        person: translate("core.frontend.spotlight.any_person"),
        agent: translate("core.frontend.spotlight.any_agent"),
    };
    const name = writer?.name ?? names[value];

    if (name !== undefined) set({ writer: { value, name, mark: writer?.mark ?? null } });

    open.value = null;
}

function choosePeriod(period: string): void {
    isCustom.value = period === "custom";

    if (period === "custom") return;

    set({ date: { type: period as "today" | "week" | "month" } });
    open.value = null;
}

function typeRange(end: "start" | "end", day: string): void {
    const range = { ...custom.value, [end]: day };

    set({ date: range.start === "" && range.end === "" ? null : range });
}

function press(event: KeyboardEvent): void {
    const target = event.target as HTMLElement;

    if (target.closest("[data-popover-panel]") !== null) return;

    const at = buttons().indexOf(target);
    const steps: Record<string, number> = { ArrowLeft: -1, ArrowRight: 1 };

    if (event.key in steps && at >= 0) {
        event.preventDefault();
        event.stopPropagation();
        buttons()[(at + steps[event.key] + buttons().length) % buttons().length]?.focus();

        return;
    }

    if (event.key === "Backspace" && at >= 0) {
        event.preventDefault();
        event.stopPropagation();
        target.closest("[data-filter-of]")?.querySelector<HTMLElement>("[data-filter-clear]")?.click();
        focusFirst();

        return;
    }

    if (event.key === "Escape" || event.key === "ArrowUp") {
        event.preventDefault();
        event.stopPropagation();
        emit("leave");

        return;
    }

    event.stopPropagation();
}

// ----------[ Exports ]----------

defineExpose({
    focusFirst,
});
</script>

<template>
    <div
        ref="row"
        class="flex flex-wrap items-center gap-2 px-4 pb-2.75 max-sm:gap-x-1.5 max-sm:pb-3"
        data-spotlight-filters
        @keydown="press"
    >
        <div class="min-w-0 flex-[0_1_auto]" data-filter-of="chat">
            <FilterButton
                :open="open === 'chat'"
                :label="translate('core.frontend.spotlight.in')"
                :chosen-text="filters.chat?.label ?? null"
                lead-icon="speech"
                :clear-label="translate('core.frontend.spotlight.remove', { name: filters.chat?.label ?? '' })"
                :width="320"
                is-tight
                raised
                @update:open="opened('chat', $event)"
                @clear="set({ chat: null })"
            >
                <SpotlightChoices
                    :words="chatWords"
                    :label="translate('core.frontend.spotlight.in')"
                    :search-label="translate('core.frontend.spotlight.search_chats')"
                    :groups="chatGroups"
                    @update:words="typeChats"
                    @choose="chooseChat"
                />
            </FilterButton>
        </div>
        <div class="min-w-0" data-filter-of="match">
            <FilterButton
                :open="open === 'match'"
                :label="translate('core.frontend.spotlight.exact_phrase')"
                :chosen-text="filters.match === 'phrase' ? null : translate(MATCH_WORDS[filters.match])"
                :clear-label="
                    translate('core.frontend.spotlight.remove', { name: translate(MATCH_WORDS[filters.match]) })
                "
                is-tight
                raised
                @update:open="opened('match', $event)"
                @clear="set({ match: 'phrase' })"
            >
                <SpotlightChoices
                    :label="translate('core.frontend.spotlight.exact_phrase')"
                    :groups="matchGroups"
                    @choose="chooseMatch"
                />
            </FilterButton>
        </div>
        <div class="min-w-0 flex-[0_1_auto]" data-filter-of="writer">
            <FilterButton
                :open="open === 'writer'"
                :label="translate('core.frontend.spotlight.from')"
                :chosen-text="filters.writer?.name ?? null"
                :lead-icon="anyWriterIcon"
                :lead-person="chosenPerson"
                :clear-label="translate('core.frontend.spotlight.remove', { name: filters.writer?.name ?? '' })"
                :width="280"
                is-tight
                raised
                @update:open="opened('writer', $event)"
                @clear="set({ writer: null })"
            >
                <SpotlightChoices
                    :words="writerWords"
                    :label="translate('core.frontend.spotlight.from')"
                    :search-label="translate('core.frontend.spotlight.search_people_and_agents')"
                    :groups="writerGroups"
                    @update:words="typeWriters"
                    @choose="chooseWriter"
                />
            </FilterButton>
        </div>
        <div class="min-w-0" data-filter-of="date">
            <FilterButton
                :open="open === 'date'"
                :label="translate('core.frontend.spotlight.date')"
                :chosen-text="dateText"
                :clear-label="translate('core.frontend.spotlight.remove', { name: dateText ?? '' })"
                :width="320"
                is-tight
                raised
                @update:open="opened('date', $event)"
                @clear="set({ date: null })"
            >
                <SpotlightChoices
                    :label="translate('core.frontend.spotlight.date')"
                    :groups="dateGroups"
                    @choose="choosePeriod"
                />
                <SpotlightRange
                    v-if="isCustom"
                    :start="custom.start"
                    :end="custom.end"
                    @start="typeRange('start', $event)"
                    @end="typeRange('end', $event)"
                />
            </FilterButton>
        </div>
        <template v-if="isAnyChosen">
            <BaseButton
                class="ml-auto py-1.5 pl-2 text-field text-text-3 hover:text-text max-sm:h-11 max-sm:py-0"
                data-filters-clear
                @click="filters = unfiltered()"
            >
                {{ translate("core.frontend.spotlight.clear") }}
            </BaseButton>
        </template>
    </div>
</template>
