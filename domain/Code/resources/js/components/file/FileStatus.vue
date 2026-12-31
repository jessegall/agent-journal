<script setup lang="ts">
import { computed } from "vue";
import type { CodePlace } from "@components/code/codePlace";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { withMarkedTurns } from "@shared/turningSigns";
import { indentOf, languageLabelOf } from "../../fileFacts";

/**
 * The status line of the editor: the branch, the path of the file in front, where the cursor stands in it, its language
 * and what it is indented with.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    branch: string | null;
    path: string | null;
    text: string | null;
    place: CodePlace;
}>();

// ----------[ Computed ]----------

const steps = computed(() => props.path?.split("/") ?? []);
const language = computed(() => (props.path === null ? null : languageLabelOf(props.path)));

const indent = computed(() => {
    const found = props.text === null ? null : indentOf(props.text);

    if (found === null) return null;
    if (found.type === "tabs") return translate("code.frontend.status.tabs");

    return translate("code.frontend.status.spaces", { count: found.count });
});
</script>

<template>
    <template v-if="branch !== null">
        <span class="flex flex-none items-center gap-1.5"><Icon name="branch" :size="12" />{{ branch }}</span>
    </template>
    <span class="min-w-0 flex-1 truncate" data-status-path>
        <template v-for="(step, index) in steps" :key="index">
            <template v-if="index > 0"> / </template>
            <span :class="{ 'text-text': index === steps.length - 1 }">{{ withMarkedTurns(step) }}</span>
        </template>
    </span>
    <template v-if="text !== null">
        <span class="flex-none tabular-nums">{{ place.line }}:{{ place.column }}</span>
        <template v-if="language !== null">
            <span class="flex-none max-[760px]:hidden">{{ language }}</span>
        </template>
        <template v-if="indent !== null">
            <span class="flex-none max-[760px]:hidden">{{ indent }}</span>
        </template>
    </template>
</template>
