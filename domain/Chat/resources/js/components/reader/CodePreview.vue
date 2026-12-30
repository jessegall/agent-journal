<script setup lang="ts">
import { computed } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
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
    fileName?: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const heading = computed(() => {
    const count = props.text.split("\n").length;

    return props.language
        ? translate("chat.frontend.reader.code_preview.language_lines", { language: props.language, count })
        : translate("chat.frontend.reader.code_preview.lines", { count });
});

const copyLabel = computed(() =>
    outcome.value === "copied"
        ? translate("chat.frontend.reader.code_preview.copied")
        : translate("core.frontend.words.copy"),
);
</script>

<template>
    <div class="m-4 overflow-hidden rounded-md border border-line bg-code-bg" data-code-preview>
        <CaptionBar :caption="heading" edge="top">
            <SecondaryButton size="small" data-code-copy @click="copy(text)">{{ copyLabel }}</SecondaryButton>
        </CaptionBar>
        <CodeLines
            class="code-lines-divided py-2.5 text-[12px] leading-[1.65] [--code-end:0.75rem] [--number-left:0.75rem]"
            :code="text"
            :file-name="fileName"
            :first-line="1"
        />
    </div>
</template>
