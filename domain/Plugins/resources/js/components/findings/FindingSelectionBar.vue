<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { numberText } from "../../composables/findingNumbers";
import { pathsOf, type FindingSelection } from "../../composables/findingSelection";

/**
 * What is picked, over the bottom of the page while there is any: how many findings and files, and what to do with them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    selection: FindingSelection;
    canGive: boolean;
}>();

const emit = defineEmits<{
    give: [];
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const count = computed(() => props.selection.count.value);
const files = computed(() => props.selection.fileCount.value);

const copyLabel = computed(() =>
    translate(outcome.value === "copied" ? "plugins.frontend.findings.copied" : "plugins.frontend.findings.copy_paths"),
);
</script>

<template>
    <template v-if="files > 0">
        <div
            role="group"
            :aria-label="translate('plugins.frontend.findings.selection')"
            class="absolute bottom-6 left-1/2 z-30 flex -translate-x-1/2 items-center gap-2 rounded-menu border border-border-3 bg-raised py-2.5 pr-2.5 pl-4.5 text-body whitespace-nowrap shadow-window max-sm:right-3 max-sm:bottom-3 max-sm:left-3 max-sm:translate-x-0 max-sm:pl-3.5"
            data-finding-selection
        >
            <span class="min-w-0 truncate font-medium text-text tabular-nums max-sm:flex-1 sm:mr-3.5">
                {{ translate("plugins.frontend.findings.selected", { count: numberText(count) }) }}
                <span class="font-normal text-text-3">
                    ·
                    {{ translate("plugins.frontend.findings.files_count", { count: files, files: numberText(files) }) }}
                </span>
            </span>
            <SecondaryButton
                size="touch"
                :aria-label="copyLabel"
                @click="copy(pathsOf(selection.picked.value).join('\n'))"
            >
                <Icon :name="outcome === 'copied' ? 'tick' : 'copy'" :size="13" />
                <span class="max-sm:hidden">{{ copyLabel }}</span>
            </SecondaryButton>
            <template v-if="canGive">
                <PrimaryButton size="touch" data-finding-selection-give @click="emit('give')">
                    <Icon name="agents" :size="13" />
                    {{ translate("plugins.frontend.findings.give") }}
                </PrimaryButton>
            </template>
            <CloseButton :label="translate('plugins.frontend.findings.clear')" @click="selection.clear()" />
        </div>
    </template>
</template>
