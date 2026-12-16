<script setup lang="ts">
import { translate } from "@shared/translate";
import type { SessionMarkData } from "@generated/types/chat";

/**
 * What an agent was given when its session started, in the dialog of the start's chat mark: the exact reply, and the
 * instruction file it had in use under a label of its own. An empty reply says so.
 */

// ----------[ Setup ]----------

defineProps<{
    content: SessionMarkData;
}>();

const HOOK = translate("chat.frontend.exports.session_mark.hook");
const FILE = translate("chat.frontend.exports.session_mark.file");
const EMPTY = translate("chat.frontend.exports.session_mark.empty");
</script>

<template>
    <div class="flex max-h-80 flex-col gap-2 overflow-y-auto px-4 py-3" data-session-mark>
        <h3 class="text-small text-text-3">{{ HOOK }}</h3>
        <pre
            class="font-mono text-badge wrap-anywhere whitespace-pre-wrap text-text"
            data-session-hook
            v-text="content.hook || EMPTY"
        />
        <template v-if="content.file !== null">
            <h3 class="text-small text-text-3">{{ FILE }}</h3>
            <pre
                class="font-mono text-badge wrap-anywhere whitespace-pre-wrap text-text"
                data-session-file
                v-text="content.file || EMPTY"
            />
        </template>
    </div>
</template>
