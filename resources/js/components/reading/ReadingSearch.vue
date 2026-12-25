<script setup lang="ts">
import { useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SearchField from "@components/form/SearchField.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import { keyLabel } from "@shared/keyLabel";
import { translate } from "@shared/translate";

/**
 * The search of a reading page, in a frame of its own: small above the contents, medium above a list, or large where the
 * page starts with it. Up, Down and Enter go through what it found.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        label: string;
        size?: "small" | "medium" | "large";
        controls?: string;
        activeDescendant?: string;
        shortcut?: string;
    }>(),
    {
        size: "small",
        controls: undefined,
        activeDescendant: undefined,
        shortcut: undefined,
    },
);

const emit = defineEmits<{
    move: [step: 1 | -1];
    run: [];
    search: [words: string];
}>();

const words = defineModel<string>({ required: true });

const SEARCH_DELAY = 120;

const SIZES = {
    small: "h-9 rounded-field border-border-2 pr-2 pl-3 max-[760px]:h-11",
    medium: "h-11 rounded-card border-border-3 pr-3 pl-5 [&_input]:text-[14px]",
    large: "h-13 rounded-card border-border-3 pr-3 pl-5 [&_input]:text-[15px] max-[760px]:pl-4.5 max-[760px]:[&_input]:text-[16px]",
};

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof SearchField>>("field");

// ----------[ Methods ]----------

function clear(): void {
    words.value = "";
    field.value?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    focus: () => field.value?.focus(),
});
</script>

<template>
    <div
        class="flex items-center gap-2 border bg-raised focus-within:border-border-3 [&_[data-search-icon]]:text-text-2"
        :class="SIZES[size]"
        data-reading-search
    >
        <SearchField
            ref="field"
            v-model="words"
            plain
            class="min-w-0 flex-1"
            :class="size === 'small' ? 'gap-2' : 'gap-3'"
            :label="label"
            :controls="controls"
            :active-descendant="activeDescendant"
            :expanded="words !== ''"
            :search-delay="SEARCH_DELAY"
            @move="emit('move', $event)"
            @run="emit('run')"
            @search="emit('search', $event)"
        />
        <template v-if="words">
            <IconButton icon="close" size="sm" :label="translate('core.frontend.reading.clear')" @click="clear" />
        </template>
        <template v-else-if="shortcut">
            <KeyboardKey variant="lined" decorative class="max-[760px]:hidden">{{ keyLabel(shortcut) }}</KeyboardKey>
        </template>
    </div>
</template>
