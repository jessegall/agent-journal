<script setup lang="ts">
import { computed } from "vue";
import { useCopy } from "@shared/useCopy";
import { translate } from "@shared/translate";
import type { SystemColourData } from "@generated/types/artifacts";

/**
 * One colour in one theme, drawn as what it is for; a press copies its value.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    colour: SystemColourData;
    value: string;
    ground: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const drawn = computed(() => {
    if (props.colour.look === "fill") return { background: props.value };
    if (props.colour.look === "line") return { borderColor: props.value, borderWidth: "2px" };

    return { color: props.value, background: props.ground, borderColor: "transparent" };
});
</script>

<template>
    <button
        type="button"
        class="min-w-0 text-left text-small focus-visible:outline-2 focus-visible:outline-focus"
        :title="colour.usage ?? undefined"
        :aria-label="translate('artifacts.frontend.system.copy', { value: props.value })"
        data-system-swatch
        @click="copy(props.value)"
    >
        <span
            class="mb-1.5 flex h-13 items-center rounded-field border border-border-2"
            :class="{ 'justify-center': colour.look !== 'word' }"
            :style="drawn"
        >
            <template v-if="colour.look === 'word'">
                <span class="px-1 text-[34px] font-semibold">
                    {{ translate("artifacts.frontend.system.specimen") }}
                </span>
            </template>
        </span>
        <b class="block truncate font-medium">{{ colour.name }}</b>
        <i class="block truncate font-mono text-meta not-italic opacity-60">
            {{ outcome === "copied" ? translate("artifacts.frontend.system.copied") : props.value }}
        </i>
    </button>
</template>
