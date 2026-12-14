<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import type { TransferChoiceData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * The files a transfer would move, each with the action that chooses it or leaves it out, then the files it cannot move.
 */

// ----------[ Setup ]----------

defineProps<{
    choices: TransferChoiceData[];
    unsupported: string[];
}>();

const UNSUPPORTED = translate("projects.frontend.transfer.transfer_dialog.unsupported");
</script>

<template>
    <ul class="divide-y divide-line" data-transfer-choices>
        <template v-for="choice in choices" :key="choice.path">
            <li class="flex items-center gap-3 py-2">
                <span class="min-w-0 flex-1 truncate font-mono text-small" v-text="choice.path" />
                <span class="text-small text-text-3" v-text="choice.change" />
                <span class="text-small text-text-3" v-text="choice.size" />
                <PageActionButton :action="choice.choiceAction" :is-primary="!choice.isChosen" />
            </li>
        </template>
    </ul>
    <template v-if="unsupported.length > 0">
        <TitledSection :title="UNSUPPORTED" :level="3" compact>
            <template v-for="path in unsupported" :key="path">
                <p class="font-mono text-small" v-text="path" />
            </template>
        </TitledSection>
    </template>
</template>
