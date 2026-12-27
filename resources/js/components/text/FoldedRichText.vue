<script setup lang="ts">
import FoldableText from "@components/text/FoldableText.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";

/**
 * A text with its markup, of which a long one shows its start until a user opens the rest. It folds only when that hides
 * more than a few lines.
 */

// ----------[ Setup ]----------

defineProps<{
    html: string;
}>();
</script>

<template>
    <FoldableText
        :text="html"
        look="page"
        :minimum-hidden="80"
        icon="caret"
        icon-after
        :button-attributes="{ 'data-folded-rich-text-toggle': '' }"
    >
        <RichText class="text-body" :html="html" />
        <template #label="{ open }">
            {{
                translate(open ? "core.frontend.text.folded_text.show_less" : "core.frontend.text.folded_text.show_all")
            }}
        </template>
    </FoldableText>
</template>

<style>
.folded-text {
    max-height: 14rem;
    overflow: hidden;
    mask-image: linear-gradient(to bottom, black 70%, transparent);
}
</style>
