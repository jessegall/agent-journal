<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * A file of code or text as numbered lines under its language and how many lines it has, with a button that copies it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
    language: string | null;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const lines = computed(() => props.text.split("\n"));
const numbers = computed(() => lines.value.map((_line, index) => index + 1).join("\n"));

const heading = computed(() => {
    const count = lines.value.length;

    return props.language
        ? translate("core.frontend.reader.code_preview.language_lines", { language: props.language, count })
        : translate("core.frontend.reader.code_preview.lines", { count });
});

const copyLabel = computed(() =>
    outcome.value === "copied"
        ? translate("core.frontend.reader.code_preview.copied")
        : translate("core.frontend.reader.code_preview.copy"),
);
</script>

<template>
    <div class="m-4 overflow-hidden rounded-md border border-line bg-code-bg" data-code-preview>
        <CaptionBar :caption="heading" edge="top">
            <SecondaryButton size="small" data-code-copy @click="copy(text)">{{ copyLabel }}</SecondaryButton>
        </CaptionBar>
        <div class="grid grid-cols-[auto_1fr] font-mono text-[12px] leading-[1.65]">
            <pre
                class="border-r border-line py-2.5 pr-2.5 pl-3 text-right text-text-3 select-none"
                aria-hidden="true"
                data-code-numbers
                v-text="numbers"
            />
            <pre class="overflow-x-auto px-3 py-2.5 text-text" data-code-text v-text="text" />
        </div>
    </div>
</template>
