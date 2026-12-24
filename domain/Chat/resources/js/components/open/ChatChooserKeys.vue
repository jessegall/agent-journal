<script setup lang="ts">
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { translate } from "@shared/translate";

/**
 * The keys of the list to open a chat from, below it; a phone has none.
 */

// ----------[ Setup ]----------

const KEY_LINES = [
    { keys: ["↑", "↓"], does: translate("chat.frontend.open_chat.key_move") },
    { keys: [translate("chat.frontend.open_chat.keys.open")], does: translate("chat.frontend.open_chat.key_open") },
    { keys: [translate("chat.frontend.open_chat.keys.close")], does: translate("chat.frontend.open_chat.key_close") },
];
</script>

<template>
    <div class="flex items-center gap-4 px-4 pb-3 text-small text-text-3 max-[760px]:hidden" data-chooser-keys>
        <template v-for="line in KEY_LINES" :key="line.does">
            <span class="inline-flex items-center gap-1.5">
                <template v-for="key in line.keys" :key="key">
                    <KeyboardKey variant="boxed">{{ key }}</KeyboardKey>
                </template>
                {{ line.does }}
            </span>
        </template>
    </div>
</template>
