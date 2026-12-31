<script setup lang="ts">
import CodeLines from "@components/code/CodeLines.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";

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
    <SettingsContent data-code-theme-example>
        <CodeLines class="text-[12px] leading-[1.65]" is-framed language="ts" :code="SAMPLE" :first-line="1" />
    </SettingsContent>
</template>
