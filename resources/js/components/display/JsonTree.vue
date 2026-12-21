<script setup lang="ts">
import JsonNode from "@components/display/JsonNode.vue";
import { computed } from "vue";
import { useShownPaths } from "@shared/shownPath";

/**
 * A JSON text under its heading as a tree whose objects and lists fold open and shut, in a box that stops at 320 px
 * and scrolls inside itself; a text that is no JSON shows as it is.
 */

// ----------[ Types ]----------

type ParsedText = { isJson: true; value: unknown } | { isJson: false };

// ----------[ Setup ]----------

const props = defineProps<{
    heading: string;
    text: string;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const parsed = computed((): ParsedText => {
    try {
        return { isJson: true, value: JSON.parse(shown(props.text)) };
    } catch {
        return { isJson: false };
    }
});
</script>

<template>
    <section>
        <h3 class="mb-1 text-badge font-medium text-text-3">{{ heading }}</h3>
        <div
            class="max-h-[320px] overflow-auto rounded-field border border-line bg-bg py-2 pr-2.5 pl-6 font-mono text-badge leading-[1.55] text-text"
            :data-json-tree="heading.toLowerCase()"
        >
            <template v-if="parsed.isJson">
                <JsonNode :value="parsed.value" :depth="0" />
            </template>
            <template v-else>
                <div class="-ml-3.5 wrap-anywhere whitespace-pre-wrap" v-text="shown(text)" />
            </template>
        </div>
    </section>
</template>
