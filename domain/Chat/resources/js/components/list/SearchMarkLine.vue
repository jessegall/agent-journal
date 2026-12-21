<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { translate, type TextKey } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ChatSearchData } from "@generated/types/chat";

/** One search in the chat and the first results it returned. */

// ----------[ Setup ]----------

const props = defineProps<{
    search: ChatSearchData;
    author: string;
}>();

const emit = defineEmits<{ open: [] }>();

const SCOPES: Record<ChatSearchData["scope"], TextKey> = {
    code: "chat.frontend.search.code",
    files: "chat.frontend.search.files",
    journal: "chat.frontend.search.journal",
    web: "chat.frontend.search.web",
};

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const dialog = useDialog();

// ----------[ Computed ]----------

const count = computed(() => translate("chat.frontend.search.results", { count: props.search.count }));
const more = computed(() => props.search.count - props.search.hits.length);
const isFileSearch = computed(() => props.search.scope === "files" || props.search.scope === "code");
const icon = computed(() => props.search.scope === "web" ? "link" : "search");

// ----------[ Methods ]----------

function openHit(index: number): void {
    if (props.search.fileDialog) {
        dialog.open(props.search.fileDialog, { values: { hit: index } });

        return;
    }

    emit("open");
}
</script>

<template>
    <div class="w-full min-w-0 max-w-140" data-search-mark>
        <component
            :is="search.count > 0 ? BaseButton : 'div'"
            class="flex min-h-6 w-full min-w-0 items-center gap-1.75 rounded-sm text-left text-badge text-text-3 focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
            :class="{ 'text-text-4': search.count === 0 }"
            :aria-expanded="search.count > 0 ? isOpen : undefined"
            data-search-toggle
            @click="search.count > 0 && (isOpen = !isOpen)"
        >
            <Icon :name="icon" :size="14" class="shrink-0" />
            <span class="max-w-[25%] shrink-0 truncate" :title="author">{{ author }}</span>
            <span :title="search.words" class="min-w-0 truncate text-text-2" :class="{ 'font-mono': isFileSearch }">
                {{ search.words }}
            </span>
            <span class="shrink-0">{{ translate(SCOPES[search.scope]) }}</span>
            <span class="ml-auto shrink-0 pl-1">{{ count }}</span>
            <Icon v-if="search.count > 0" :name="isOpen ? 'chevron-down' : 'chevron'" :size="12" />
        </component>
        <FoldRegion :is-open="isOpen">
            <div class="ml-1.5 flex flex-col gap-0.5 border-l border-line pl-3.5 text-badge text-text-2">
                <component
                    v-for="(hit, index) in search.hits"
                    :key="index"
                    :is="hit.href ? (search.scope === 'web' ? 'a' : Link) : BaseButton"
                    :href="hit.href ?? undefined"
                    :target="search.scope === 'web' ? '_blank' : undefined"
                    :rel="search.scope === 'web' ? 'noopener noreferrer' : undefined"
                    class="flex min-h-6 w-full min-w-0 items-center gap-1.75 rounded-sm text-left hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
                    data-search-hit
                    @click="!hit.href && openHit(index)"
                >
                    <Icon :name="search.scope === 'web' ? 'link' : 'file'" :size="13" class="shrink-0" />
                    <span :title="hit.title" class="min-w-0 truncate" :class="{ 'font-mono': isFileSearch }">{{ hit.title }}</span>
                    <span v-if="hit.line" class="ml-auto shrink-0 text-text-3">
                        {{ translate("chat.frontend.search.line", { line: hit.line }) }}
                    </span>
                    <span v-if="hit.site" class="ml-auto max-w-[35%] shrink-0 truncate text-text-3">{{ hit.site }}</span>
                </component>
                <BaseButton
                    v-if="more > 0"
                    class="flex min-h-6 items-center gap-1.75 self-start rounded-sm px-1 text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
                    data-search-more
                    @click="emit('open')"
                >
                    {{ translate("chat.frontend.search.more", { count: more }) }}
                    <Icon name="chevron" :size="12" />
                </BaseButton>
            </div>
        </FoldRegion>
    </div>
</template>
