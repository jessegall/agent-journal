<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { OpenFindingData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import FindingSkill from "./FindingSkill.vue";

/**
 * The open finding under its code on a phone: what it means, the one before and after it, and giving it to an agent.
 */

// ----------[ Setup ]----------

defineProps<{
    open: OpenFindingData;
    canGive: boolean;
}>();

const emit = defineEmits<{
    give: [];
    copy: [];
    go: [id: string | null];
}>();
</script>

<template>
    <section
        class="flex max-h-[45%] flex-none flex-col gap-3 overflow-y-auto border-t border-border-3 bg-panel px-4 pt-4 pb-4 sm:hidden"
        :aria-label="open.rule.name"
        data-finding-sheet
    >
        <div>
            <p class="m-0 flex items-baseline gap-2">
                <b class="text-[15px] font-semibold text-text">{{ open.rule.name }}</b>
                <template v-if="open.isNew">
                    <span class="text-small text-tone-warn">{{ translate("plugins.frontend.findings.new") }}</span>
                </template>
                <span class="ml-auto text-small text-text-3">
                    {{ translate("plugins.frontend.findings.line", { line: open.line }) }}
                </span>
            </p>
            <template v-if="open.text">
                <p
                    class="m-0 mt-1.5 text-body leading-[1.45] break-words whitespace-pre-wrap text-text"
                    data-finding-sentence
                >
                    {{ open.text }}
                </p>
            </template>
            <template v-if="open.rule.meaning">
                <p class="m-0 mt-1.5 text-body leading-[1.45] text-text-2">{{ open.rule.meaning }}</p>
            </template>
            <template v-if="open.rule.skill"><FindingSkill :name="open.rule.skill" class="mt-2" /></template>
        </div>
        <div class="flex flex-none items-center gap-2">
            <SecondaryButton
                class="h-11! w-13"
                :disabled="open.previousId === null"
                :aria-label="translate('plugins.frontend.findings.previous')"
                @click="emit('go', open.previousId)"
            >
                <Icon name="back" :size="14" />
            </SecondaryButton>
            <span class="flex-1 text-center text-body text-text tabular-nums">
                {{
                    translate("plugins.frontend.findings.of", {
                        checked: numberText(open.position),
                        total: numberText(open.count),
                    })
                }}
            </span>
            <SecondaryButton
                class="h-11! w-13"
                :disabled="open.nextId === null"
                :aria-label="translate('plugins.frontend.findings.next')"
                @click="emit('go', open.nextId)"
            >
                <Icon name="arrow" :size="14" />
            </SecondaryButton>
        </div>
        <div class="flex flex-none gap-2">
            <template v-if="canGive">
                <PrimaryButton class="h-11! flex-1" @click="emit('give')">
                    <Icon name="agents" :size="13" />
                    {{ translate("plugins.frontend.findings.give") }}
                </PrimaryButton>
            </template>
            <SecondaryButton
                class="h-11! w-13"
                :aria-label="translate('plugins.frontend.findings.copy_path')"
                @click="emit('copy')"
            >
                <Icon name="copy" :size="14" />
            </SecondaryButton>
        </div>
    </section>
</template>
