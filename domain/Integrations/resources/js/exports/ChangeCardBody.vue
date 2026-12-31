<script setup lang="ts">
import CodeLines from "@components/code/CodeLines.vue";
import CardTerminal from "@components/terminal/CardTerminal.vue";
import { translate } from "@shared/translate";
import type { IntegrationChangeCardData } from "@generated/types/integrations";
import ChangeDecisionButtons from "../components/ChangeDecisionButtons.vue";

/**
 * What stands under the title of a prepared change on its card: what is sent from edge to edge, then who wants to send it
 * with the buttons that decide it, and what the service gave back once it was sent.
 */

// ----------[ Setup ]----------

defineProps<{
    card: IntegrationChangeCardData;
}>();

const REQUEST_LABEL = translate("integrations.frontend.exports.card_body.request");
</script>

<template>
    <div data-change-card-body>
        <CardTerminal :content="card.decision.request.key" starts-at-top :label="REQUEST_LABEL">
            <CodeLines
                class="bg-transparent! px-3 pt-2 pb-2.5 text-[11.5px] leading-[1.6]"
                is-wrapped
                :code="card.decision.request.code"
                :language="card.decision.request.language"
                data-change-request
            />
        </CardTerminal>
        <template v-if="card.decision.allow">
            <div class="flex flex-wrap items-center gap-2 px-3 pt-2.5 pb-3">
                <span class="min-w-0 flex-1 text-small text-text-3">{{ card.decision.askedLine }}</span>
                <ChangeDecisionButtons :decision="card.decision" />
            </div>
        </template>
        <template v-if="card.decision.output">
            <div class="flex flex-col gap-1 px-3 pt-2.5 pb-3">
                <span class="text-small text-text-3">{{ card.decision.outputLabel }}</span>
                <p
                    class="border-l-2 border-border-3 pl-2.5 text-body wrap-anywhere whitespace-pre-wrap text-text"
                    data-change-output
                    v-text="card.decision.output.code"
                />
            </div>
        </template>
    </div>
</template>
