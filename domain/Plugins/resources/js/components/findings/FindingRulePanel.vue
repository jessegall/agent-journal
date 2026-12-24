<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import ScrollPane from "@components/layout/ScrollPane.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { FindingListData, FindingRuleData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { overviewHref } from "../../composables/findingLinks";
import FindingBars from "./FindingBars.vue";
import FindingRepair from "./FindingRepair.vue";
import FindingRuleActions from "./FindingRuleActions.vue";
import FindingRuleCounts from "./FindingRuleCounts.vue";

/**
 * One rule: how many findings it has, what it means, how to repair one, and the folders they are in. On a phone it is
 * short, above the files.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    list: FindingListData;
    rule: FindingRuleData;
    canGive: boolean;
    firstHref: string | null;
    folderHref: (folder: string) => string;
}>();

const emit = defineEmits<{
    give: [];
}>();

const FOLDERS_SHOWN = 5;

// ----------[ Composables ]----------

const { copy } = useCopy();

// ----------[ Computed ]----------

const exampleName = computed(() => props.list.files[0]?.path ?? "");
const backHref = computed(() => overviewHref(props.list, { ...props.list.filter, rules: [] }));
</script>

<template>
    <section class="flex min-w-0 flex-1 flex-col max-sm:flex-none" :aria-label="rule.name" data-finding-rule>
        <header class="flex h-11 flex-none items-center gap-2 border-b border-line pr-2.5 pl-2 text-body sm:pl-6.5">
            <IconButton
                icon="back"
                size="lg"
                class="sm:hidden"
                :label="translate('core.frontend.words.back')"
                :href="backHref"
            />
            <Icon name="lines" :size="14" class="text-text-3 max-sm:hidden" />
            <span class="max-sm:font-medium max-sm:text-text sm:text-text-2">
                {{ translate("plugins.frontend.findings.rule") }}
            </span>
            <span class="flex-1 sm:hidden" />
            <Menu :label="translate('plugins.frontend.findings.actions')">
                <MenuItem @click="copy(list.files.map((file) => file.path).join('\n'))">
                    <template #leading><Icon name="copy" :size="14" /></template>
                    {{ translate("plugins.frontend.findings.copy_paths") }}
                </MenuItem>
            </Menu>
            <span class="flex-1 max-sm:hidden" />
            <IconButton
                icon="close"
                size="lg"
                class="max-sm:hidden"
                :label="translate('core.frontend.words.close')"
                :href="backHref"
            />
        </header>
        <ScrollPane class="max-sm:overflow-visible!">
            <div class="max-w-205 px-4 pt-4 pb-4 max-sm:border-b max-sm:border-line sm:px-10 sm:pt-7 sm:pb-10">
                <h1 class="m-0 text-[20px] leading-[1.3] font-semibold text-text sm:text-[24px]">{{ rule.name }}</h1>
                <FindingRuleCounts :rule="rule" :total="list.total" class="mt-1.5" />
                <div
                    class="flex flex-col gap-2 text-[14px] leading-[1.6] text-text-2 sm:hidden"
                    data-finding-rule-short
                >
                    <template v-if="rule.meaning">
                        <p class="m-0 mt-2">{{ rule.meaning }}</p>
                    </template>
                    <template v-if="rule.repair">
                        <p class="m-0">{{ rule.repair }}</p>
                    </template>
                </div>
                <FindingRuleActions
                    :first-href="firstHref"
                    :can-give="canGive && rule.count > 0"
                    class="mt-5"
                    @give="emit('give')"
                />
                <div class="mt-7 flex flex-col gap-7 max-sm:hidden">
                    <template v-if="rule.meaning">
                        <section>
                            <h2 class="m-0 mb-2.5 text-[14px] font-semibold text-text">
                                {{ translate("plugins.frontend.findings.meaning") }}
                            </h2>
                            <p class="m-0 max-w-[64ch] text-[14px] leading-[1.6] text-text-2">{{ rule.meaning }}</p>
                        </section>
                    </template>
                    <template v-if="rule.repair || rule.skill || rule.wrong || rule.right">
                        <FindingRepair :rule="rule" :file-name="exampleName" />
                    </template>
                    <template v-if="list.folders.length > 0">
                        <FindingBars
                            :title="translate('plugins.frontend.findings.folders')"
                            :groups="list.folders"
                            :limit="FOLDERS_SHOWN"
                            :href-of="folderHref"
                            is-code
                            dense
                            class="max-w-140"
                        />
                    </template>
                </div>
            </div>
        </ScrollPane>
    </section>
</template>
