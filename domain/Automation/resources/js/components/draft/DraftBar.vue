<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { AutomationDraftData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import type { useDraftChanges } from "../../composables/useDraftChanges";
import AskAgentButton from "./AskAgentButton.vue";

/**
 * The end of the bar of a draft: whether everything is saved, what is left to fill in, Ask an agent, and Turn on. The rest is in the
 * menu beside its name.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: AutomationDraftData;
    changes: ReturnType<typeof useDraftChanges>;
    isInChat?: boolean;
}>();

// ----------[ Composables ]----------

const { isUnsaved, hasFailed, save } = props.changes;

// ----------[ Computed ]----------

const firstLeft = computed(() => props.draft.left[0]);

const saved = computed(() => {
    if (hasFailed.value) return translate("automation.frontend.draft.not_saved");

    return isUnsaved.value
        ? translate("core.frontend.feedback.save_mark.saving")
        : translate("core.frontend.feedback.save_mark.saved");
});

// ----------[ Methods ]----------

function goToLeft(): void {
    const field = document.querySelector<HTMLElement>(`[data-field="${CSS.escape(firstLeft.value)}"]`);

    field?.scrollIntoView({ block: "center" });
    field?.focus();
}
</script>

<template>
    <template v-if="draft.canChange">
        <span
            class="px-2 text-field whitespace-nowrap"
            :class="[hasFailed ? 'text-danger-text' : 'text-text-3', { 'max-sm:hidden': !hasFailed && !isUnsaved }]"
            role="status"
            data-draft-saved
        >
            {{ saved }}
        </span>
        <template v-if="hasFailed">
            <SecondaryButton size="touch" data-save-again @click="save">
                {{ translate("automation.frontend.draft.try_again") }}
            </SecondaryButton>
        </template>
        <template v-else-if="firstLeft">
            <BaseButton
                class="flex h-7 items-center gap-1.5 rounded-button px-2 text-field whitespace-nowrap text-tone-warn hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-11"
                data-draft-left
                @click="goToLeft"
            >
                <Icon name="alert" :size="14" />
                {{ draft.leftLabel }}
            </BaseButton>
        </template>
        <template v-if="draft.ask">
            <AskAgentButton :ask="draft.ask" :is-in-chat="isInChat" />
        </template>
        <PageActionButton :action="draft.turnOn" :pending="isUnsaved && !hasFailed" is-primary size="touch" />
    </template>
</template>
