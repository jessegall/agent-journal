<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import ExtensionDetails from "./ExtensionDetails.vue";
import type { ExtensionFrameData } from "@/generated/types/core";

/**
 * What every state of the page of one extension shows: its name, where it comes from and its details, around what the
 * state shows of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    frame: ExtensionFrameData;
}>();

defineSlots<{
    default(): unknown;
    control?(): unknown;
}>();
</script>

<template>
    <div class="max-w-225 px-settings pt-2 pb-8" data-extension-frame>
        <header class="flex items-start gap-4">
            <IconTile :icon="frame.icon" is-large />
            <div class="min-w-0 flex-1">
                <h2 class="m-0 text-heading font-semibold text-text">{{ frame.name }}</h2>
                <template v-if="frame.line">
                    <p class="mt-1 mb-0 text-empty text-text">{{ frame.line }}</p>
                </template>
                <p class="mt-2 mb-0 flex flex-wrap items-center gap-x-4 gap-y-1 text-field text-text-3">
                    <a
                        :href="frame.repositoryHref"
                        class="flex items-center gap-1.5 hover:text-text"
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Icon :name="frame.isAtGithub ? 'github' : 'link'" :size="13" />
                        {{ frame.repository }}
                    </a>
                    <template v-if="frame.version">
                        <span>{{ frame.version }}</span>
                    </template>
                    <template v-if="frame.fitText">
                        <span class="flex items-center gap-1.5" :class="{ 'text-danger': !frame.isFitting }">
                            <Icon
                                :name="frame.isFitting ? 'tick' : 'close'"
                                :size="13"
                                :class="{ 'text-good': frame.isFitting }"
                            />
                            {{ frame.fitText }}
                        </span>
                    </template>
                </p>
            </div>
            <slot name="control" />
        </header>
        <div class="mt-7 pl-5 @2xl/page:pl-16">
            <slot />
            <ExtensionDetails class="mt-8" :title="frame.detailsTitle" :rows="frame.details" />
        </div>
    </div>
</template>
