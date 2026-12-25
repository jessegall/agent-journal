<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import TitledLine from "@components/text/TitledLine.vue";
import { translate } from "@shared/translate";
import type { AccountUpdatesData } from "@generated/types/integrations";
import DecisionAnswers from "../DecisionAnswers.vue";

/**
 * The question whether updates of the journal may use an account, for its user.
 */

// ----------[ Setup ]----------

defineProps<{
    updates: AccountUpdatesData;
}>();
</script>

<template>
    <div
        class="mx-6 flex flex-wrap items-center gap-x-3.5 gap-y-3 rounded-card border border-border-2 px-3.5 py-2.5"
        data-update-question
    >
        <Icon name="download" class="flex-none text-text-2" />
        <TitledLine
            :title="translate('integrations.frontend.updates.question')"
            :line="translate('integrations.frontend.updates.line')"
            class="min-w-48 flex-1 text-body text-text"
        />
        <DecisionAnswers :answers="updates.choices" has-main />
    </div>
</template>
