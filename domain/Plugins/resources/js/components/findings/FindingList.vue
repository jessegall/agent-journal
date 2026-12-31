<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import type { FindingCodeData, FindingListData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { overviewHref } from "../../composables/findingLinks";
import { numberText, splitPath } from "../../composables/findingNumbers";
import FindingListLines from "./FindingListLines.vue";

/**
 * The files the findings are in, the fullest first, each of which opens at its first finding. The open file has its lines
 * under it, each with what it belongs to.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    list: FindingListData;
    code: FindingCodeData | null;
    moreHref: string;
    hrefOf: (id: string) => string;
}>();

const emit = defineEmits<{
    name: [name: string];
}>();

const SEARCH_DELAY = 250;

// ----------[ State ]----------

const name = ref(props.list.filter.name ?? "");

// ----------[ Computed ]----------

const backHref = computed(() => overviewHref(props.list, { ...props.list.filter, rules: [] }));
const more = computed(() => props.list.fileCount - props.list.files.length);

const files = computed(() =>
    props.list.files.map((file) => {
        const { folder, name } = splitPath(file.path);

        return { ...file, name, above: folder.slice(0, -1), isOpen: file.path === props.list.open?.path };
    }),
);

// ----------[ Watchers ]----------

watch(
    () => props.list.filter.name,
    (sent) => (name.value = sent ?? ""),
);
</script>

<template>
    <nav
        class="flex min-h-0 flex-col max-sm:flex-none sm:w-75 sm:flex-none sm:border-r sm:border-line"
        :aria-label="translate('plugins.frontend.findings.files')"
        data-finding-list
    >
        <header class="flex h-11 flex-none items-center gap-2 border-b border-line px-2 text-body max-sm:hidden">
            <IconButton icon="back" size="lg" :label="translate('core.frontend.words.back')" :href="backHref" />
            <span class="truncate font-medium text-text" :title="list.title">{{ list.title }}</span>
            <span class="text-text-3 tabular-nums">{{ numberText(list.count) }}</span>
        </header>
        <div class="flex-none px-3 pt-2.5 pb-1.5 max-sm:hidden">
            <SearchField
                v-model="name"
                inset
                :label="translate('plugins.frontend.findings.file_name')"
                :search-delay="SEARCH_DELAY"
                @search="emit('name', $event.trim())"
            />
        </div>
        <ul
            class="m-0 min-h-0 flex-1 list-none overflow-y-auto px-2 pb-4 max-sm:overflow-visible max-sm:pt-2"
            scroll-region
        >
            <template v-for="file in files" :key="file.path">
                <li data-finding-list-file>
                    <Link
                        :href="hrefOf(file.firstId)"
                        preserve-state
                        class="flex h-13 items-center gap-2 rounded-button pr-2 pl-1.5 outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:h-11.5"
                        :aria-expanded="file.isOpen"
                    >
                        <Icon
                            :name="file.isOpen ? 'chevron-down' : 'chevron'"
                            :size="12"
                            class="flex-none text-text-3"
                        />
                        <span class="min-w-0 flex-1 leading-[1.4]" :title="file.path">
                            <span class="block truncate text-body text-text">{{ file.name }}</span>
                            <span class="block truncate text-small text-text-3">{{ file.above }}</span>
                        </span>
                        <span class="flex-none text-small text-text-2 tabular-nums">{{ numberText(file.count) }}</span>
                    </Link>
                    <template v-if="file.isOpen">
                        <FindingListLines :list="list" :code="code" :href-of="hrefOf" />
                    </template>
                </li>
            </template>
            <template v-if="more > 0">
                <li>
                    <Link
                        :href="moreHref"
                        preserve-scroll
                        preserve-state
                        class="flex h-11 items-center rounded-button px-2 text-body text-text-2 hover:bg-hover"
                        data-finding-list-more
                    >
                        {{ translate("plugins.frontend.findings.more", { count: numberText(more) }) }}
                    </Link>
                </li>
            </template>
        </ul>
    </nav>
</template>
