<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { translate } from "@shared/translate";
import { useShownPaths } from "@shared/shownPath";

/**
 * A text as it was written, of which a long one shows its first lines until a user opens the rest.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

const SHORT_LENGTH = 240;
const SHORT_LINES = 4;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const isLong = computed(() => props.text.length > SHORT_LENGTH || props.text.split("\n").length > SHORT_LINES);
</script>

<template>
    <div>
        <p
            class="text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]"
            :class="{ 'line-clamp-4': isLong && !isOpen }"
            data-folded-text
            v-text="shown(text)"
        />
        <template v-if="isLong">
            <BaseButton
                class="mt-1 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                :aria-expanded="isOpen"
                data-folded-text-toggle
                @click="isOpen = !isOpen"
            >
                {{
                    isOpen
                        ? translate("core.frontend.text.folded_text.show_less")
                        : translate("core.frontend.text.folded_text.show_all")
                }}
            </BaseButton>
        </template>
    </div>
</template>
