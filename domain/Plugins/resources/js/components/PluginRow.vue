<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { PluginListItemData } from "@generated/types/plugins";

/**
 * One plugin in the list, which opens its page: its name and source, its release, its projects, its last check and what
 * it waits for. A small page keeps the name, the state and the button.
 */

// ----------[ Setup ]----------

defineProps<{
    plugin: PluginListItemData;
}>();
</script>

<template>
    <div
        class="relative min-h-15 border-b border-line py-2 text-field hover:bg-hover"
        data-plugin-row
        :data-context-menu="plugin.contextMenu?.mark"
    >
        <Link
            :href="plugin.href!"
            :data-context-menu="plugin.contextMenu?.mark"
            class="flex min-w-0 items-center gap-3 outline-none after:absolute after:inset-0 focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-focus"
        >
            <IconTile icon="plug" class="size-8" />
            <span class="min-w-0">
                <span class="block truncate font-medium text-text">{{ plugin.label }}</span>
                <span class="block truncate text-small text-text-3 @max-[860px]:hidden">{{ plugin.line }}</span>
                <template v-if="plugin.updateLabel">
                    <span class="block truncate text-small text-text-3" role="status">
                        {{ plugin.updateLabel }}
                    </span>
                </template>
                <StateBadge v-bind="plugin.state" class="@min-[860px]:hidden" />
            </span>
        </Link>
        <span class="truncate text-small text-text-2 @max-[860px]:hidden">{{ plugin.version }}</span>
        <span class="truncate text-small text-text-2 @max-[860px]:hidden">{{ plugin.projects }}</span>
        <StateBadge v-bind="plugin.state" class="@max-[860px]:hidden" />
        <span class="relative z-1 flex items-center justify-self-end gap-1">
            <template v-if="plugin.step">
                <SecondaryButton size="touch" :href="plugin.step.href">{{ plugin.step.label }}</SecondaryButton>
            </template>
            <template v-if="plugin.contextMenu">
                <ItemMenuButton :mark="plugin.contextMenu.mark" :subject="plugin.label" />
            </template>
        </span>
        <Icon name="chevron" :size="14" class="text-text-4 @max-[860px]:hidden" />
    </div>
</template>
