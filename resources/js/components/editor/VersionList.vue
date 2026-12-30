<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import { dayTime } from "@shared/format";
import type { EditorVersionData } from "@generated/types/core";

/**
 * Every version of a text: who wrote it, when, and what changed where that is given. One opens in the place of the text.
 */

// ----------[ Setup ]----------

defineProps<{
    versions: EditorVersionData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <nav class="flex flex-col gap-0.5 p-2" data-version-list>
        <template v-for="version in versions" :key="version.key">
            <Link
                :href="version.href"
                preserve-state
                preserve-scroll
                :aria-current="version.isShown || undefined"
                class="flex items-center gap-2.5 rounded-lg p-2 text-field focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                :class="version.isShown ? 'bg-sel' : 'hover:bg-hover'"
            >
                <ActorAvatar :name="version.name" />
                <span class="min-w-0 flex-1">
                    <span class="flex items-baseline gap-2">
                        <span class="truncate text-text">{{ version.name }}</span>
                        <template v-if="version.change">
                            <span class="shrink-0 text-small text-text-3" data-version-time>
                                {{ dayTime(version.time, new Date()) }}
                            </span>
                        </template>
                    </span>
                    <span class="block truncate text-small text-text-3" :title="version.change ?? undefined">
                        {{ version.change ?? dayTime(version.time, new Date()) }}
                    </span>
                </span>
                <template v-if="version.detail">
                    <span class="text-small text-text-3">{{ version.detail }}</span>
                </template>
            </Link>
        </template>
    </nav>
</template>
