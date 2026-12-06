<script setup lang="ts">
import { visitLink } from "../../dockLinks";
import Button from "@components/button/Button.vue";
import type { ButtonNode } from "@generated/types/chat";

/**
 * A button its owner declared: it opens a page, which checks the viewer's access as it opens.
 */
const props = defineProps<{ node: ButtonNode }>();

const buttonStyles = {
    primary: "primary",
    secondary: "bordered",
    quiet: "word",
} as const satisfies Record<ButtonNode["emphasis"], string>;

function press(): void {
    visitLink(props.node.target);
}
</script>

<template>
    <Button class="w-fit" :variant="buttonStyles[node.emphasis]" size="small" @click="press">{{ node.label }}</Button>
</template>
