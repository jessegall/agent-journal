<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import SettingsHeading from "@components/settings/SettingsHeading.vue";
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
    <div data-extension-frame>
        <SettingsHeading :title="frame.name" :line="frame.line" is-large>
            <template #lead><IconTile :icon="frame.icon" is-large /></template>
            <template #under>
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
            </template>
            <template v-if="$slots.control" #default><slot name="control" /></template>
        </SettingsHeading>
        <slot />
        <ExtensionDetails :title="frame.detailsTitle" :rows="frame.details" />
    </div>
</template>
