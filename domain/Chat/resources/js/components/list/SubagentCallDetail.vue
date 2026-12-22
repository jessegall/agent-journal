<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import JsonTree from "@components/display/JsonTree.vue";
import { translate } from "@shared/translate";
import { useSubagentCall } from "../../composables/useSubagentCall";

/**
 * What a tool of a subagent was given and what it answered, read when its line opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    callKey: string;
}>();

// ----------[ Composables ]----------

const { call, hasFailed, readCall } = useSubagentCall(
    () => props.callKey,
    () => true,
);
</script>

<template>
    <div class="flex flex-col gap-2.5 pt-1 pr-6 pb-3 pl-14 text-small" data-subagent-call>
        <template v-if="call">
            <template v-if="call.refusal">
                <p class="text-danger" data-subagent-call-refusal>{{ call.refusal }}</p>
            </template>
            <JsonTree :heading="translate('chat.frontend.list.subagent_call.input')" :text="call.input" />
            <template v-if="call.output">
                <JsonTree :heading="translate('chat.frontend.list.subagent_call.output')" :text="call.output" />
            </template>
            <template v-else>
                <p class="text-text-3" data-subagent-call-no-output>{{ translate("chat.frontend.list.subagent_call.no_output") }}</p>
            </template>
        </template>
        <template v-else>
            <p class="flex gap-2 text-text-3" role="status">
                <template v-if="hasFailed">
                    {{ translate("chat.frontend.list.subagent_call.load_failed") }}
                    <BaseButton class="underline" @click="readCall">
                        {{ translate("chat.frontend.list.subagent_call.retry") }}
                    </BaseButton>
                </template>
                <template v-else>{{ translate("chat.frontend.list.subagent_call.loading") }}</template>
            </p>
        </template>
    </div>
</template>
