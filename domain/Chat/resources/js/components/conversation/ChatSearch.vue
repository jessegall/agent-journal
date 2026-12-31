<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SearchField from "@components/form/SearchField.vue";
import { translate } from "@shared/translate";
import { useDismissal } from "@shared/useDismissal";
import { useFullScreen } from "@shared/fullScreen";
import { isSearchAsked, useChatSearch } from "../../composables/useChatSearch";

/**
 * The search bar at the top right of the chat: the words, which result of how many, and by whom, with the way to the
 * older and the newer one. Enter goes to the older one, Shift and Enter to the newer one, and Escape closes it.
 * In full screen it takes Escape from anywhere on the page, as it closes before full screen ends.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    showMessage: (id: string) => void;
}>();

const emit = defineEmits<{
    closed: [];
}>();

const TYPING_PAUSE = 250;

// ----------[ State ]----------

const typed = ref("");
const field = useTemplateRef<InstanceType<typeof SearchField>>("field");

// ----------[ Composables ]----------

const { isOpen, words, at, hits, isCut, isAnswered, search, step, close } = useChatSearch(props.showMessage);
const { isFullScreen } = useFullScreen();
const dismissal = useDismissal({ isInside: () => true, dismiss: leave, close: leave });

// ----------[ Computed ]----------

const count = computed(() => {
    if (!isAnswered.value) return "";

    if (hits.value.length === 0) return translate("chat.frontend.find.none");

    const total = isCut.value ? `${hits.value.length}+` : hits.value.length;

    return translate("chat.frontend.find.count", { at: at.value + 1, total });
});

const writer = computed(() => hits.value[at.value]?.writer);

// ----------[ Watchers ]----------

watch(isSearchAsked, (isAsked) => {
    if (!isAsked) return;

    isOpen.value = true;
    isSearchAsked.value = false;
});

watch(isOpen, async (opened) => {
    if (!opened) return;

    typed.value = "";
    await nextTick();
    field.value?.focus();
});

watch([isOpen, isFullScreen], ([opened, filled]) => (opened && filled ? dismissal.listen() : dismissal.forget()));

// ----------[ Methods ]----------

function press(event: KeyboardEvent): void {
    if (event.key === "Escape") {
        event.preventDefault();
        event.stopPropagation();
        leave();
    } else if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        step(event.key === "ArrowDown" ? 1 : -1);
    } else if (event.key === "Enter" && event.target instanceof HTMLInputElement) {
        event.preventDefault();

        if (typed.value.trim() !== words.value) search(typed.value);
        else step(event.shiftKey ? -1 : 1);
    }
}

function searchWhenNew(value: string): void {
    if (value.trim() !== words.value) search(value);
}

function leave(): void {
    close();
    emit("closed");
}
</script>

<template>
    <template v-if="isOpen">
        <div
            class="absolute top-2 right-3 z-(--z-strip) flex w-96 max-w-[calc(100%-1.5rem)] items-center gap-1 rounded-card border border-border-2 bg-raised py-1 pr-1 pl-2 shadow-pop"
            role="search"
            data-chat-search
            @keydown="press"
        >
            <SearchField
                ref="field"
                v-model="typed"
                plain
                class="min-w-0 flex-1"
                :label="translate('chat.frontend.find.label')"
                :search-delay="TYPING_PAUSE"
                @search="searchWhenNew"
            />
            <span class="flex-none text-small text-text-3 tabular-nums" role="status" data-chat-search-count>
                {{ count }}
            </span>
            <template v-if="writer">
                <span class="max-w-24 truncate text-small text-text-3" data-chat-search-writer>{{ writer }}</span>
            </template>
            <IconButton
                icon="chevron-down"
                class="rotate-180"
                :label="translate('chat.frontend.find.newer')"
                data-chat-search-newer
                @click="step(-1)"
            />
            <IconButton
                icon="chevron-down"
                :label="translate('chat.frontend.find.older')"
                data-chat-search-older
                @click="step(1)"
            />
            <IconButton
                icon="close"
                :label="translate('core.frontend.words.close')"
                data-chat-search-close
                @click="leave"
            />
        </div>
    </template>
</template>

<style>
::highlight(chat-search) {
    background-color: color-mix(in srgb, var(--color-tone-work) 40%, transparent);
}
</style>
