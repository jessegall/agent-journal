<script setup lang="ts">
import { onMounted, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";

/**
 * A text with its markup, of which a long one shows its start until a user opens the rest. It folds only when that hides
 * more than a few lines.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    html: string;
}>();

const FOLDED_HEIGHT = 224;
const LEAST_HIDDEN = 80;

// ----------[ State ]----------

const isLong = ref(false);
const isOpen = ref(false);
const box = useTemplateRef<HTMLElement>("box");

// ----------[ Watchers ]----------

watch(() => props.html, measure, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(measure);

// ----------[ Methods ]----------

function measure(): void {
    isLong.value = (box.value?.scrollHeight ?? 0) > FOLDED_HEIGHT + LEAST_HIDDEN;
}
</script>

<template>
    <div>
        <div ref="box" :class="{ 'folded-text max-h-56 overflow-hidden': isLong && !isOpen }" @focusin="isOpen = true">
            <RichText class="text-body" :html="html" />
        </div>
        <template v-if="isLong">
            <BaseButton
                class="mt-2 inline-flex items-center gap-1 text-small text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                data-folded-rich-text-toggle
                @click="isOpen = !isOpen"
            >
                {{
                    isOpen
                        ? translate("core.frontend.text.folded_text.show_less")
                        : translate("core.frontend.text.folded_text.show_all")
                }}
                <Icon name="caret" :size="12" :class="{ 'rotate-180': isOpen }" />
            </BaseButton>
        </template>
    </div>
</template>

<style scoped>
.folded-text {
    mask-image: linear-gradient(to bottom, black 70%, transparent);
}
</style>
