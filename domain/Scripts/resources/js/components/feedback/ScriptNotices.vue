<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import ScriptNotice from "./ScriptNotice.vue";

/**
 * What the writer of a script has to know above its text: a version saved elsewhere, where it runs, and the lines that
 * were taken over from another version.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    offeredText: string | null;
    scopeNotice?: string | null;
    taken: { from: number; to: number } | null;
}>();

const emit = defineEmits<{
    takeOver: [text: string];
    undo: [];
}>();

// ----------[ Computed ]----------

const takenLines = computed(() => {
    if (props.taken === null) return "";

    const { from, to } = props.taken;

    return from === to
        ? translate("scripts.frontend.reader.line_changed", { from })
        : translate("scripts.frontend.reader.lines_changed", { from, to });
});
</script>

<template>
    <template v-if="offeredText">
        <ScriptNotice :text="translate('scripts.frontend.reader.changed_elsewhere')" data-script-offered>
            <SecondaryButton size="small" data-script-take-over @click="emit('takeOver', offeredText)">
                {{ translate("scripts.frontend.reader.take_that_version") }}
            </SecondaryButton>
        </ScriptNotice>
    </template>
    <template v-if="scopeNotice">
        <ScriptNotice :text="scopeNotice" data-script-scope-notice />
    </template>
    <template v-if="taken">
        <ScriptNotice :text="takenLines" data-script-taken>
            <SecondaryButton size="small" data-script-undo @click="emit('undo')">
                {{ translate("scripts.frontend.reader.undo") }}
            </SecondaryButton>
        </ScriptNotice>
    </template>
</template>
