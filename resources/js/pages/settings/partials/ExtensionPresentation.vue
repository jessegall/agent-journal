<script setup lang="ts">
import { computed } from "vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import ExtensionPictures from "./ExtensionPictures.vue";
import ExtensionPromises from "./ExtensionPromises.vue";
import type { ExtensionLookData } from "@/generated/types/core";

/**
 * A version of an extension in pictures and words. One picture stands beside the words where there is room, several
 * stand above them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    look: ExtensionLookData;
}>();

// ----------[ Computed ]----------

const hasOnePicture = computed(() => props.look.pictures.length === 1);
</script>

<template>
    <template v-if="look.pictures.length > 1">
        <SettingsContent><ExtensionPictures :look="look" /></SettingsContent>
    </template>
    <SettingsContent>
        <template v-if="hasOnePicture">
            <div class="grid gap-x-8 gap-y-6 @4xl/page:grid-cols-[minmax(0,1fr)_minmax(0,18rem)]">
                <ExtensionPictures :look="look" />
                <div class="grid content-start gap-6"><ExtensionPromises :look="look" /></div>
            </div>
        </template>
        <template v-else>
            <div class="grid gap-x-8 gap-y-6 @2xl/page:grid-cols-2"><ExtensionPromises :look="look" /></div>
        </template>
    </SettingsContent>
</template>
