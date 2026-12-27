<script setup lang="ts">
import { translate } from "@shared/translate";
import type { SessionMarkData } from "@generated/types/chat";

/**
 * What an agent was given when its session started, in the dialog of the start's chat mark. An empty reply says so.
 */

// ----------[ Setup ]----------

defineProps<{
    content: SessionMarkData;
}>();

const HOOK = translate("chat.frontend.exports.session_mark.hook");
const EMPTY = translate("chat.frontend.exports.session_mark.empty");
</script>

<template>
    <div class="flex flex-col gap-2 px-4 py-3" data-session-mark>
        <h3 class="text-small text-text-3">{{ HOOK }}</h3>
        <pre
            class="font-mono text-badge wrap-anywhere whitespace-pre-wrap text-text"
            data-session-hook
            v-text="content.hook || EMPTY"
        />
    </div>
</template>
