<script setup lang="ts">
const GRIP_KEYS = ["Alt+ArrowUp", "Alt+ArrowDown"].join(" ");
const SPACING = IS_IN_DIALOG ? "-mx-2 self-stretch" : "w-full gap-2.5";
const SPACE = "\u00a0";
const STYLES = { added: "added-words px-0.5", removed: "removed-words px-0.5", kept: "" };
const EXTRA_CLASS = "Bright Large Class";
const request = { label: "Internal request value" };
</script>

<template>
    <nav :class="[SPACING, EXTRA_CLASS]" :aria-keyshortcuts="GRIP_KEYS" aria-label="Choose a label">
        <template v-for="line in action.lines" :key="`${line.change} ${line.name} ${line.text}`">
            <span :class="STYLES[line.change]">{{ SPACE }}{{ line.text }}</span>
        </template>
    </nav>
</template>
