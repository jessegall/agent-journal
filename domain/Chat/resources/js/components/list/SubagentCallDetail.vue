<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import JsonTree from "@components/display/JsonTree.vue";
import { translate } from "@shared/translate";
import ChatTerminalLine from "../display/ChatTerminalLine.vue";
import { useSubagentCall } from "../../composables/useSubagentCall";

/**
 * What a tool of a subagent was given and what it answered, or the whole command with what it printed, read when its
 * line opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    callKey: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Composables ]----------

const { call, hasFailed, readCall } = useSubagentCall(() => props.callKey);
</script>

<template>
    <template v-if="call?.command">
        <ol class="bg-term py-2 pl-3 font-mono text-[12px] leading-[1.65] text-term-text" data-subagent-call-command>
            <ChatTerminalLine :line="call.command" is-open @turn="emit('close')" />
        </ol>
    </template>
    <template v-else>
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
                    <p class="text-text-3" data-subagent-call-no-output>
                        {{ translate("chat.frontend.list.subagent_call.no_output") }}
                    </p>
                </template>
            </template>
            <template v-else>
                <p class="flex gap-2 text-text-3" role="status">
                    <template v-if="hasFailed">
                        {{ translate("chat.frontend.list.subagent_call.load_failed") }}
                        <BaseButton class="underline" @click="readCall">
                            {{ translate("core.frontend.words.retry") }}
                        </BaseButton>
                    </template>
                    <template v-else>{{ translate("chat.frontend.list.subagent_call.loading") }}</template>
                </p>
            </template>
        </div>
    </template>
</template>
