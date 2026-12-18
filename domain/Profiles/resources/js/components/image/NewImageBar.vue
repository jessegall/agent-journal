<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import TextLink from "@components/text/TextLink.vue";
import { translate } from "@shared/translate";
import type { PageLinkData } from "@/generated/types/core";

/**
 * The bar under a new image: what it still needs, a way to a new profile when every profile has an image, Cancel and Create.
 */

// ----------[ Setup ]----------

defineProps<{
    missing: string;
    newProfile: PageLinkData | null;
    listHref: string;
    isReady: boolean;
}>();

defineEmits<{
    create: [];
}>();
</script>

<template>
    <footer
        class="flex flex-wrap items-center justify-end gap-x-3 gap-y-2 border-t border-border-2 bg-raised py-2.5 pr-4 pl-6"
        data-new-image-bar
    >
        <p class="min-w-0 flex-1 text-field text-text-2" aria-live="polite">{{ missing }}</p>
        <template v-if="newProfile">
            <TextLink :href="newProfile.href">{{ newProfile.label }}</TextLink>
        </template>
        <GhostButton :href="listHref" data-new-image-cancel>
            {{ translate("toolkits.frontend.image.cancel") }}
        </GhostButton>
        <PrimaryButton :disabled="!isReady" data-new-image-create @click="$emit('create')">
            {{ translate("toolkits.frontend.image.create") }}
        </PrimaryButton>
    </footer>
</template>
