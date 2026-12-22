<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { translate } from "@shared/translate";
import type { ChatSearchData } from "@generated/types/chat";

/** One search in the chat and the first results it returned. */

// ----------[ Setup ]----------

const props = defineProps<{
    search: ChatSearchData;
    author: string;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const count = computed(() => translate("chat.frontend.search.results", { count: props.search.count }));
const more = computed(() => props.search.count - props.search.hits.length);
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
            <Icon name="search" :size="14" class="shrink-0" />
            <span class="max-w-[25%] shrink-0 truncate" :title="author">{{ author }}</span>
            <span :title="search.words" class="min-w-0 truncate text-text-2">{{ search.words }}</span>
            <span :title="search.place" class="max-w-[35%] shrink-0 truncate">{{ search.place }}</span>
            <span class="ml-auto shrink-0 pl-1">{{ count }}</span>
            <Icon v-if="search.count > 0" :name="isOpen ? 'chevron-down' : 'chevron'" :size="12" />
        </component>
        <FoldRegion :is-open="isOpen">
            <div class="ml-1.5 flex flex-col gap-0.5 border-l border-line pl-3.5 text-badge text-text-2">
                <component
                    v-for="(hit, index) in search.hits"
                    :key="index"
                    :is="hit.href ? Link : BaseButton"
                    :href="hit.href ?? undefined"
                    class="flex min-h-6 w-full min-w-0 items-center gap-1.75 rounded-sm text-left hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
                    data-search-hit
                    @click="!hit.href && emit('open')"
                >
                    <Icon name="records" :size="13" class="shrink-0" />
                    <span :title="hit.title" class="min-w-0 truncate">{{ hit.title }}</span>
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
