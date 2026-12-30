<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import type { FindingCodeData, FindingMarkData, OpenFindingData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText, splitPath } from "../../composables/findingNumbers";
import type { FindingSelection } from "../../composables/findingSelection";
import FindingAside from "./FindingAside.vue";
import FindingCode from "./FindingCode.vue";
import FindingSheet from "./FindingSheet.vue";

/**
 * One finding in the code of its file, with what it means beside it, the way to the one before and after it, and the keys
 * for all of it at the bottom.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: OpenFindingData;
    code: FindingCodeData | null;
    canGive: boolean;
    selection: FindingSelection;
    closeHref: string;
    closeLabel: string;
    hrefOf: (mark: FindingMarkData) => string;
}>();

const emit = defineEmits<{
    go: [id: string | null];
    give: [];
    pick: [];
    copy: [];
}>();

// ----------[ Computed ]----------

const path = computed(() => splitPath(props.open.path));
const isPicked = computed(() => props.selection.isPicked(props.open.path, props.open.id));
const text = computed(() => (props.code?.path === props.open.path ? props.code.text : null));

const keys = computed(() => {
    const listed = [
        { key: "J", does: translate("plugins.frontend.findings.next") },
        { key: "K", does: translate("plugins.frontend.findings.previous") },
        { key: "N", does: translate("plugins.frontend.findings.next_file") },
        { key: "X", does: translate("plugins.frontend.findings.select") },
        { key: "C", does: translate("plugins.frontend.findings.copy_path") },
    ];

    if (props.canGive) listed.push({ key: "G", does: translate("plugins.frontend.findings.give") });

    return listed;
});
</script>

<template>
    <section class="flex min-h-0 min-w-0 flex-1 flex-col" :aria-label="open.path" data-finding-code-panel>
        <header class="flex h-11 flex-none items-center gap-2 border-b border-line pr-2.5 pl-2 text-body sm:pl-4.5">
            <IconButton
                icon="back"
                size="lg"
                class="sm:hidden"
                :label="translate('core.frontend.words.back')"
                :href="closeHref"
            />
            <Icon name="file" :size="14" class="flex-none text-text-3 max-sm:hidden" />
            <span class="min-w-0 truncate text-text max-sm:font-medium sm:font-mono sm:text-small" :title="open.path">
                <span class="text-text-3 max-sm:hidden">{{ path.folder }}</span>
                <span>{{ path.name }}</span>
            </span>
            <IconButton
                icon="copy"
                size="lg"
                class="max-sm:hidden"
                :label="translate('plugins.frontend.findings.copy_path')"
                @click="emit('copy')"
            />
            <span class="flex-1" />
            <IconButton
                icon="chevron-back"
                size="lg"
                class="max-sm:hidden"
                :label="translate('plugins.frontend.findings.previous')"
                :disabled="open.previousId === null"
                data-finding-previous
                @click="emit('go', open.previousId)"
            />
            <span class="text-text tabular-nums max-sm:hidden" data-finding-position>
                {{
                    translate("plugins.frontend.findings.of", {
                        checked: numberText(open.position),
                        total: numberText(open.count),
                    })
                }}
            </span>
            <IconButton
                icon="chevron"
                size="lg"
                class="max-sm:hidden"
                :label="translate('plugins.frontend.findings.next')"
                :disabled="open.nextId === null"
                data-finding-next
                @click="emit('go', open.nextId)"
            />
            <IconButton
                icon="close"
                size="lg"
                class="max-sm:hidden"
                :label="translate('core.frontend.words.close')"
                :href="closeHref"
            />
            <Menu :label="translate('plugins.frontend.findings.actions')" class="sm:hidden">
                <MenuItem @click="emit('copy')">
                    <template #leading><Icon name="copy" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.copy_path") }}
                </MenuItem>
                <MenuItem :disabled="open.nextFileId === null" @click="emit('go', open.nextFileId)">
                    <template #leading><Icon name="file" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.next_file") }}
                </MenuItem>
                <MenuItem :checked="isPicked" @click="emit('pick')">
                    <template #leading><Icon name="tick" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.select") }}
                </MenuItem>
            </Menu>
        </header>
        <div class="flex min-h-0 flex-1" :aria-busy="code === null">
            <FindingCode :open="open" :text="text" />
            <FindingAside
                :open="open"
                :can-give="canGive"
                :is-picked="isPicked"
                :href-of="hrefOf"
                @give="emit('give')"
                @pick="emit('pick')"
            />
        </div>
        <FindingSheet
            :open="open"
            :can-give="canGive"
            @give="emit('give')"
            @copy="emit('copy')"
            @go="emit('go', $event)"
        />
        <footer
            class="flex h-9 flex-none items-center gap-4.5 overflow-hidden border-t border-line px-5 text-small whitespace-nowrap text-text-3 max-sm:hidden"
            data-finding-keys
        >
            <template v-for="{ key, does } in keys" :key="key">
                <span class="flex items-center gap-1.5">
                    <KeyboardKey variant="boxed">{{ key }}</KeyboardKey>
                    {{ does }}
                </span>
            </template>
            <span class="flex-1" />
            <span class="flex items-center gap-1.5">
                <KeyboardKey variant="boxed">{{ translate("plugins.frontend.findings.escape") }}</KeyboardKey>
                {{ closeLabel }}
            </span>
        </footer>
    </section>
</template>
