<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import type { ArtifactPreviewData } from "@generated/types/artifacts";
import ScreenFrame from "./ScreenFrame.vue";

/**
 * One screen drawn small with its name under it, which opens the artifact on that screen; a screen that cannot be shown
 * says why in its place.
 */

// ----------[ Setup ]----------

defineProps<{
    screen: ArtifactPreviewData;
}>();
</script>

<template>
    <Link
        :href="screen.href"
        :title="screen.title"
        class="flex min-w-0 flex-col gap-1 rounded-field focus-visible:outline-2 focus-visible:outline-focus"
        data-screen-preview
    >
        <span class="block aspect-4/3 overflow-hidden rounded-field border border-border-1 bg-bg-3">
            <template v-if="screen.frame">
                <ScreenFrame :frame="screen.frame" is-lazy is-contained />
            </template>
            <template v-else>
                <span class="flex h-full items-center justify-center p-2 text-center text-small text-text-3">
                    {{ screen.line }}
                </span>
            </template>
        </span>
        <span class="truncate text-small text-text-2">{{ screen.title }}</span>
    </Link>
</template>
