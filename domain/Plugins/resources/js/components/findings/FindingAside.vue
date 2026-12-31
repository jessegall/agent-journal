<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { FindingMarkData, OpenFindingData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingSkill from "./FindingSkill.vue";

/**
 * What the open finding means and how to repair it, beside its code, with the other rules the file has findings of.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: OpenFindingData;
    canGive: boolean;
    isPicked: boolean;
    hrefOf: (mark: FindingMarkData) => string;
}>();

const emit = defineEmits<{
    give: [];
    pick: [];
}>();

// ----------[ Computed ]----------

const others = computed(() => props.open.marks.filter((mark) => !mark.isListed));
</script>

<template>
    <aside
        class="w-68 flex-none overflow-y-auto border-l border-line px-5 py-4.5 text-body leading-[1.55] text-text-2 max-sm:hidden"
        :aria-label="open.rule.name"
        data-finding-aside
    >
        <h2 class="m-0 text-[16px] leading-[1.3] font-semibold text-text">{{ open.rule.name }}</h2>
        <p class="m-0 mt-1 text-small text-text-3">
            {{ translate("plugins.frontend.findings.line", { line: open.line }) }}
            <template v-if="open.isNew">
                ·
                <span class="text-tone-warn">{{ translate("plugins.frontend.findings.new") }}</span>
            </template>
        </p>
        <template v-if="open.text">
            <p class="m-0 mt-3 break-words whitespace-pre-wrap text-text" data-finding-sentence>{{ open.text }}</p>
        </template>
        <template v-if="open.rule.meaning">
            <h3 class="mt-4.5 mb-1 text-small font-normal text-text-3">
                {{ translate("plugins.frontend.findings.meaning") }}
            </h3>
            <p class="m-0">{{ open.rule.meaning }}</p>
        </template>
        <template v-if="open.rule.repair">
            <h3 class="mt-4.5 mb-1 text-small font-normal text-text-3">
                {{ translate("plugins.frontend.findings.repair_title") }}
            </h3>
            <p class="m-0">{{ open.rule.repair }}</p>
        </template>
        <template v-if="open.rule.skill"><FindingSkill :name="open.rule.skill" class="mt-2.5" /></template>
        <template v-if="canGive">
            <div class="mt-6 flex flex-col gap-2">
                <PrimaryButton is-wide data-finding-give @click="emit('give')">
                    <Icon name="agents" :size="13" />
                    {{ translate("plugins.frontend.findings.give") }}
                </PrimaryButton>
                <SecondaryButton is-wide :aria-pressed="isPicked" data-finding-pick @click="emit('pick')">
                    <Icon :name="isPicked ? 'close' : 'tick'" :size="13" />
                    {{
                        translate(isPicked ? "plugins.frontend.findings.unselect" : "plugins.frontend.findings.select")
                    }}
                </SecondaryButton>
            </div>
        </template>
        <template v-if="others.length > 0">
            <h3 class="mt-6 mb-1 text-small font-normal text-text-3">
                {{ translate("plugins.frontend.findings.also") }}
            </h3>
            <ul class="m-0 list-none p-0">
                <template v-for="mark in others" :key="mark.id">
                    <li>
                        <Link
                            :href="hrefOf(mark)"
                            preserve-state
                            class="-mx-2 flex h-7 items-center gap-2.5 rounded-control px-2 text-text hover:bg-hover"
                            data-finding-other
                        >
                            <span class="w-6.5 flex-none text-right font-mono text-small text-text-3">
                                {{ mark.line }}
                            </span>
                            <span class="truncate" :title="mark.rule">{{ mark.rule }}</span>
                        </Link>
                    </li>
                </template>
            </ul>
        </template>
    </aside>
</template>
