<script setup lang="ts">
import WordedToggle from "@components/form/WordedToggle.vue";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { AccountUpdatesData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";
import OverviewSection from "./OverviewSection.vue";

/**
 * Whether updates of the journal use an account, with the switch that changes it.
 */

// ----------[ Setup ]----------

defineProps<{
    updates: AccountUpdatesData;
}>();

const LABEL = translate("integrations.frontend.updates.switch");

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <OverviewSection :title="translate('integrations.frontend.updates.journal')" data-update-switch>
        <OverviewLine :name="LABEL">
            <p class="m-0 text-small text-text-3">{{ translate("integrations.frontend.updates.line") }}</p>
            <template #end>
                <WordedToggle
                    :label="LABEL"
                    :word="updates.word"
                    :is-on="updates.isOn"
                    @turn="choose(updates.turn)"
                />
            </template>
        </OverviewLine>
    </OverviewSection>
</template>
