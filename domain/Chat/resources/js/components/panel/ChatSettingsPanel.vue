<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import SwitchMark from "@components/form/SwitchMark.vue";
import { translate } from "@shared/translate";
import type { ChatSettingsData } from "@generated/types/chat";

/**
 * The settings of a chat, each a switch under what it is about. Whoever only reads along sees how they stand.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    settings?: ChatSettingsData;
}>();

defineOptions({
    inheritAttrs: false,
});

const SUBAGENTS = translate("chat.frontend.panel.settings.subagents");
const READ_OUTSIDE = translate("chat.frontend.panel.settings.read_outside");

// ----------[ Composables ]----------

const change = useForm({ letsSubagentsReadOutside: false });

// ----------[ Methods ]----------

function flipReadOutside(): void {
    if (props.settings === undefined || !props.settings.isEditable || change.processing) return;

    change.letsSubagentsReadOutside = !props.settings.letsSubagentsReadOutside;
    change.post(props.settings.href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <template v-if="settings">
        <div class="py-1.5" data-chat-settings>
            <h3 class="px-4 pt-1.5 pb-1 text-small text-text-3">{{ SUBAGENTS }}</h3>
            <BaseButton
                class="flex min-h-10 w-full items-center gap-3 px-4 text-left text-field outline-none hover:bg-hover focus-visible:bg-hover pointer-coarse:min-h-14"
                role="switch"
                :aria-checked="settings.letsSubagentsReadOutside"
                :disabled="!settings.isEditable || change.processing"
                data-chat-setting="read-outside"
                @click="flipReadOutside"
            >
                <span class="min-w-0 flex-1 truncate">{{ READ_OUTSIDE }}</span>
                <SwitchMark :checked="settings.letsSubagentsReadOutside" />
            </BaseButton>
        </div>
    </template>
</template>
