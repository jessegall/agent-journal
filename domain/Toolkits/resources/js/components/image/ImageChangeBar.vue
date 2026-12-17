<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { translate } from "@shared/translate";
import type { ImageDraftData } from "@/generated/types/toolkits";

/**
 * What Save adds to an image and takes away, or why it cannot be saved, with Discard and Save at the end.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    draft: ImageDraftData | null;
    refusal: string;
    isSaving: boolean;
}>();

defineEmits<{
    discard: [];
    save: [];
}>();

// ----------[ Computed ]----------

const problem = computed(() => props.refusal || props.draft?.problem || "");
const added = computed(() => (problem.value ? "" : (props.draft?.added.join(", ") ?? "")));
const removed = computed(() => (problem.value ? "" : (props.draft?.removed.join(", ") ?? "")));
const isSame = computed(() => props.draft !== null && !problem.value && !added.value && !removed.value);

const changes = computed(() =>
    [
        { label: translate("toolkits.frontend.image.adds"), commands: added.value },
        { label: translate("toolkits.frontend.image.takes_away"), commands: removed.value },
    ].filter((change) => change.commands),
);
</script>

<template>
    <footer
        class="sticky bottom-0 flex flex-wrap items-center justify-end gap-x-3 gap-y-2 border-t border-border-2 bg-raised py-2.5 pr-4 pl-6"
        data-image-change-bar
    >
        <div class="min-w-0 flex-1 basis-55 text-field @max-2xl:basis-full" aria-live="polite">
            <template v-if="problem">
                <p class="text-danger" data-image-problem>{{ problem }}</p>
            </template>
            <template v-for="change in changes" :key="change.label">
                <p>
                    {{ change.label }}
                    <span class="font-mono text-small">{{ change.commands }}</span>
                </p>
            </template>
            <template v-if="isSame">
                <p>{{ translate("toolkits.frontend.image.same") }}</p>
            </template>
        </div>
        <GhostButton :disabled="isSaving" data-image-discard @click="$emit('discard')">
            {{ translate("toolkits.frontend.image.discard") }}
        </GhostButton>
        <PrimaryButton :disabled="!draft?.preview" :pending="isSaving" data-image-save @click="$emit('save')">
            {{ translate("toolkits.frontend.image.save") }}
        </PrimaryButton>
    </footer>
</template>
