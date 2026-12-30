<script setup lang="ts">
import CodeLines from "@components/code/CodeLines.vue";

/**
 * A few lines of code in the chosen theme, under its setting.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

const SAMPLE = `// Greets everyone by name.
function greet(names: string[]): string {
    return names.map((name) => "Hello, " + name).join(", ");
}`;
</script>

<template>
    <div class="px-settings pb-6" data-code-theme-example>
        <CodeLines
            class="rounded-card border border-line py-2.5 text-[12px] leading-[1.65] [--code-end:0.75rem] [--number-left:0.75rem]"
            language="ts"
            :code="SAMPLE"
            :first-line="1"
        />
    </div>
</template>
