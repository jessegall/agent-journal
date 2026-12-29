<script setup lang="ts">
import Input from "@components/form/Input.vue";
import type { ReleaseFileData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import ScreenFrame from "../ScreenFrame.vue";

/**
 * One file of a copy under review: its caption, its frame at the size who gets the link sees it, and its own bytes.
 */

// ----------[ Setup ]----------

defineProps<{
    file: ReleaseFileData;
}>();

const emit = defineEmits<{
    open: [];
}>();

const caption = defineModel<string>("caption", { required: true });
</script>

<template>
    <figure class="m-0 flex flex-col gap-1.5" :data-release-file="file.position">
        <figcaption class="flex items-center gap-2">
            <Input
                v-model="caption"
                class="min-w-0 flex-1"
                maxlength="80"
                :aria-label="translate('artifacts.frontend.review.caption')"
                data-release-caption
            />
            <span class="text-small text-text-3">{{ file.frame.width }} × {{ file.frame.height }}</span>
            <a
                :href="file.fileHref"
                target="_blank"
                rel="noopener"
                class="text-small text-text underline decoration-border-3 underline-offset-2"
                data-release-own-file
            >
                {{ translate("artifacts.frontend.review.file") }}
            </a>
        </figcaption>
        <ScreenFrame :frame="file.frame" @load="emit('open')" />
    </figure>
</template>
