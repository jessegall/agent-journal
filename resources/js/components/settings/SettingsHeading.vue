<script setup lang="ts">
import SettingsBand from "@components/settings/SettingsBand.vue";

/**
 * The heading of a settings page: its title with a line under it, and at the right what can be done with the whole page.
 * A large one opens the page of one record, such as an extension, after its icon.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line?: string | null;
    isLarge?: boolean;
}>();

defineSlots<{
    default?: () => unknown;
    lead?: () => unknown;
    under?: () => unknown;
}>();
</script>

<template>
    <SettingsBand class="flex-none" data-settings-heading>
        <header class="flex gap-4 pt-5" :class="isLarge ? 'items-start pb-6' : 'items-center pb-4'">
            <slot name="lead" />
            <div class="min-w-0 flex-1">
                <h2
                    class="m-0 font-semibold text-text"
                    :class="isLarge ? 'text-heading wrap-anywhere' : 'truncate text-title'"
                >
                    {{ title }}
                </h2>
                <template v-if="line">
                    <p
                        class="m-0 mt-0.75"
                        :class="isLarge ? 'text-empty text-text' : 'text-small text-text-2'"
                        data-settings-section-line
                    >
                        {{ line }}
                    </p>
                </template>
                <slot name="under" />
            </div>
            <template v-if="$slots.default">
                <div class="flex flex-none items-center gap-2" data-settings-end><slot /></div>
            </template>
        </header>
    </SettingsBand>
</template>
