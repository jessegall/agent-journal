<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Checkbox from "@components/form/Checkbox.vue";
import Icon from "@components/icon/Icon.vue";
import type { FindingFileData, FindingLineData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText, splitPath } from "../../composables/findingNumbers";
import FindingTaskChip from "./FindingTaskChip.vue";

/**
 * One file with its findings by rule, that can be picked and opened to its lines, each of which opens in the code.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    file: FindingFileData;
    isPicked: boolean;
    isOpen: boolean;
    lines: readonly FindingLineData[] | null;
    hrefOf: (id: string) => string;
}>();

const emit = defineEmits<{
    pick: [];
    open: [];
    menu: [event: MouseEvent];
}>();

// ----------[ Computed ]----------

const path = computed(() => splitPath(props.file.path));

const folder = computed(() => {
    const above = `${props.file.folder}/`;

    return path.value.folder.startsWith(above) ? path.value.folder.slice(above.length) : path.value.folder;
});

const rules = computed(() => props.file.rules.map((rule) => `${rule.label} ${numberText(rule.count)}`).join(" · "));
</script>

<template>
    <li data-finding-file :data-path="file.path">
        <div
            class="mx-1.5 flex min-h-13 items-center gap-3 rounded-button px-2.5 hover:bg-hover sm:mx-3 sm:h-10 sm:min-h-0 sm:px-3"
            :class="{ 'bg-sel': isPicked }"
            @contextmenu.prevent.stop="emit('menu', $event)"
        >
            <Checkbox :model-value="isPicked" :aria-label="file.path" @update:model-value="emit('pick')" />
            <BaseButton
                class="flex min-w-0 flex-1 items-center gap-x-3 self-stretch text-left outline-none focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                data-finding-file-open
                @click="emit('open')"
            >
                <Icon :name="isOpen ? 'chevron-down' : 'chevron'" :size="12" class="flex-none text-text-3" />
                <span class="flex min-w-0 flex-1 max-sm:flex-col sm:items-center sm:gap-3">
                    <span class="truncate font-mono text-field text-text sm:w-107.5 sm:flex-none" :title="file.path">
                        <span class="text-text-3">{{ folder }}</span>
                        <span>{{ path.name }}</span>
                    </span>
                    <span class="min-w-0 truncate text-small text-text-3 sm:flex-1" :title="rules">{{ rules }}</span>
                </span>
            </BaseButton>
            <template v-if="file.task"><FindingTaskChip :task="file.task" /></template>
            <span class="w-10 flex-none text-right text-body font-medium text-text tabular-nums">
                {{ numberText(file.count) }}
            </span>
        </div>
        <template v-if="isOpen">
            <ul class="m-0 list-none p-0" :aria-busy="!lines">
                <template v-if="!lines">
                    <li class="mx-3 flex h-8 items-center pl-16 text-field text-text-3">
                        {{ translate("plugins.frontend.findings.loading") }}
                    </li>
                </template>
                <template v-for="line in lines ?? []" :key="line.id">
                    <li>
                        <Link
                            :href="hrefOf(line.id)"
                            class="mx-1.5 flex min-h-10 items-center gap-3 rounded-button pr-3 pl-6 text-field outline-none hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:mx-3 sm:h-8 sm:min-h-0 sm:pl-16.5"
                            data-finding-line
                        >
                            <span class="w-8.5 flex-none text-right font-mono text-small text-text-3">
                                {{ line.line }}
                            </span>
                            <span class="w-37.5 flex-none truncate text-text" :title="line.rule">{{ line.rule }}</span>
                            <span class="min-w-0 truncate font-mono text-small text-text-3">{{ line.name }}</span>
                        </Link>
                    </li>
                </template>
            </ul>
        </template>
    </li>
</template>
