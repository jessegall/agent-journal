<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";
import SettingsName from "@components/settings/SettingsName.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { useSearchedWords } from "@/composables/searchedWords";

/**
 * One item of a settings page: its name with a line under it, and at the right its value or control, which moves under
 * the name where there is no room. With an address, or as a button, a press anywhere on it opens it. A changed setting has
 * a dot in the margin, and the words searched for are marked.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    line?: string | null;
    changeLabel?: string;
    href?: string | null;
    isButton?: boolean;
    isOpen?: boolean;
    isQuiet?: boolean;
    disabledReason?: string | null;
}>();

defineSlots<{
    default?: () => unknown;
    lead?: () => unknown;
    marks?: () => unknown;
    under?: () => unknown;
    below?: () => unknown;
}>();

const emit = defineEmits<{
    press: [];
}>();

// ----------[ Composables ]----------

const markedWords = useSearchedWords();

// ----------[ Computed ]----------

const opens = computed(() => Boolean(props.href) || props.isButton);
</script>

<template>
    <SettingsBand class="group/setting relative" :class="{ 'hover:bg-hover': opens }" data-settings-item>
        <div class="flex min-h-15 flex-wrap items-center gap-x-4 gap-y-2 py-settings-item">
            <slot name="lead" />
            <div class="min-w-0 flex-1 basis-40" data-settings-text>
                <div
                    class="flex flex-wrap items-center gap-x-2.5 text-body font-medium wrap-anywhere"
                    :class="isQuiet ? 'text-text-3' : 'text-text'"
                >
                    <SettingsName
                        :title="title"
                        :change-label="changeLabel"
                        :href="href"
                        :is-button="isButton"
                        :is-open="isOpen"
                        :disabled-reason="disabledReason"
                        @press="emit('press')"
                    />
                    <slot name="marks" />
                </div>
                <template v-if="line">
                    <p class="m-0 max-w-160 text-field wrap-anywhere whitespace-pre-line text-text-3">
                        <HighlightedText :text="line" :words="markedWords" />
                    </p>
                </template>
                <slot name="under" />
            </div>
            <template v-if="$slots.default">
                <div
                    class="relative z-1 ml-auto flex max-w-full flex-none items-center justify-end gap-2 empty:hidden"
                    data-settings-end
                >
                    <slot />
                </div>
            </template>
            <template v-else-if="opens">
                <Icon
                    name="chevron"
                    :size="14"
                    class="flex-none text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                    :class="{ 'rotate-90': isOpen }"
                />
            </template>
        </div>
        <slot name="below" />
    </SettingsBand>
</template>
