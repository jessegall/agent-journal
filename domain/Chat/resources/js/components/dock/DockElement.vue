<script setup lang="ts">
import type { Component } from "vue";
import type { DockNode } from "@generated/types/chat";
import ButtonElement from "./ButtonElement.vue";
import ChatExcerptElement from "./ChatExcerptElement.vue";
import ConsoleOutputElement from "./ConsoleOutputElement.vue";
import CountedProgressElement from "./CountedProgressElement.vue";
import DisclosureElement from "./DisclosureElement.vue";
import DurationElement from "./DurationElement.vue";
import GroupElement from "./GroupElement.vue";
import IndeterminateProgressElement from "./IndeterminateProgressElement.vue";
import RichTextElement from "./RichTextElement.vue";
import InlineElement from "./InlineElement.vue";
import StackElement from "./StackElement.vue";
import StateLabelElement from "./StateLabelElement.vue";
import SubtitleElement from "./SubtitleElement.vue";

/**
 * One element of a docked card, drawn by the renderer of its type. The map names a renderer for every type the element map
 * generates, so a type without one fails the type check.
 */
defineProps<{ node: DockNode; path: string }>();

const renderers: Record<DockNode["type"], Component> = {
    stack: StackElement,
    row: InlineElement,
    group: GroupElement,
    disclosure: DisclosureElement,
    subtitle: SubtitleElement,
    "state-label": StateLabelElement,
    "counted-progress": CountedProgressElement,
    "indeterminate-progress": IndeterminateProgressElement,
    duration: DurationElement,
    "console-output": ConsoleOutputElement,
    "messages-excerpt": ChatExcerptElement,
    button: ButtonElement,
    "rich-text": RichTextElement,
};
</script>

<template>
    <component :is="renderers[node.type]" :node="node" :path="path" />
</template>
