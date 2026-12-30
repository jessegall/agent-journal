<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import JsonKey from "@components/display/JsonKey.vue";
import Icon from "@components/icon/Icon.vue";
import { computed, ref } from "vue";

/**
 * One value of a JSON tree under its key: an object or a list folds open and shut on its line and shows how many
 * entries it holds while shut; a plain value shows coloured by its type, a text with its line breaks.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    name?: string;
    value: unknown;
    depth: number;
    hasComma?: boolean;
}>();

const OPEN_DEPTH = 1;

// ----------[ State ]----------

const isOpen = ref(props.depth <= OPEN_DEPTH);

// ----------[ Computed ]----------

const isBranch = computed(() => typeof props.value === "object" && props.value !== null);
const isList = computed(() => Array.isArray(props.value));
const entries = computed(() => Object.entries(props.value as object));
const opening = computed(() => (isList.value ? "[" : "{"));
const closing = computed(() => (isList.value ? "]" : "}"));
const leafText = computed(() => (typeof props.value === "string" ? `"${props.value}"` : JSON.stringify(props.value)));

const leafColour = computed(() => {
    const colours: Record<string, string> = {
        string: "text-(--script-string,var(--color-sx-str))",
        number: "text-(--script-number,var(--color-sx-num))",
    };

    return colours[typeof props.value] ?? "text-(--script-keyword,var(--color-sx-lit))";
});

// ----------[ Methods ]----------

function toggle(): void {
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <template v-if="isBranch">
        <div data-json-branch>
            <BaseButton
                class="-ml-4 flex items-start gap-1 rounded-sm text-left hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                @click="toggle"
            >
                <Icon
                    name="chevron"
                    :size="12"
                    class="mt-[3px] flex-none opacity-60 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                    :class="isOpen && 'rotate-90'"
                />
                <span>
                    <JsonKey :name="name" />
                    <span class="text-(--scheme-code-quiet,var(--color-sx-punct))">{{ opening }}</span>
                    <template v-if="!isOpen">
                        <span class="px-1 opacity-60" data-json-count>{{ entries.length }}</span>
                        <span class="text-(--scheme-code-quiet,var(--color-sx-punct))">
                            {{ closing }}{{ hasComma ? "," : "" }}
                        </span>
                    </template>
                </span>
            </BaseButton>
            <template v-if="isOpen">
                <div class="ml-[5px] border-l border-line pl-4">
                    <template v-for="([key, child], place) in entries" :key="key">
                        <JsonNode
                            :name="isList ? undefined : key"
                            :value="child"
                            :depth="depth + 1"
                            :has-comma="place < entries.length - 1"
                        />
                    </template>
                </div>
                <div class="text-(--scheme-code-quiet,var(--color-sx-punct))">
                    {{ closing }}{{ hasComma ? "," : "" }}
                </div>
            </template>
        </div>
    </template>
    <template v-else>
        <div class="wrap-anywhere whitespace-pre-wrap" data-json-leaf>
            <JsonKey :name="name" />
            <span :class="leafColour">{{ leafText }}</span>
            <span class="text-(--scheme-code-quiet,var(--color-sx-punct))">{{ hasComma ? "," : "" }}</span>
        </div>
    </template>
</template>
