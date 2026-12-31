<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { CodePlace } from "@components/code/codePlace";
import EmptyState from "@components/feedback/EmptyState.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { translate } from "@shared/translate";
import type { CodeAnswerData } from "@generated/types/code";
import { nameOf } from "../../fileTree";
import { refusalWords } from "../../refusalWords";

/**
 * The file in front: its code, its picture, or why it does not show.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
    answer?: CodeAnswerData;
}>();

const emit = defineEmits<{
    place: [place: CodePlace];
    retry: [];
}>();

// ----------[ Computed ]----------

const name = computed(() => nameOf(props.path));
const file = computed(() => props.answer?.file ?? null);
const refusal = computed(() => props.answer?.refusal ?? null);

const picture = computed(() =>
    file.value?.type === "picture" ? `data:${file.value.media};base64,${file.value.content}` : null,
);
</script>

<template>
    <div class="h-full min-h-0" :data-open-file="path">
        <template v-if="answer === undefined">
            <SkeletonLines class="px-12 py-4" :count="12" :label="name" />
        </template>
        <template v-else-if="refusal !== null">
            <div class="flex h-full items-center justify-center">
                <EmptyState v-bind="refusalWords(refusal, 'file')">
                    <template v-if="!['preparing', 'private', 'link'].includes(refusal)" #actions>
                        <SecondaryButton class="mt-3" @click="emit('retry')">
                            {{ translate("code.frontend.file.try_again") }}
                        </SecondaryButton>
                    </template>
                </EmptyState>
            </div>
        </template>
        <template v-else-if="picture !== null">
            <div class="flex h-full items-center justify-center overflow-auto p-6">
                <img :src="picture" :alt="name" class="max-h-full max-w-full object-contain" />
            </div>
        </template>
        <template v-else>
            <CodeLines
                class="h-full"
                :code="file?.text ?? ''"
                :file-name="name"
                :label="path"
                is-whole
                @place="(place) => emit('place', place)"
            />
        </template>
    </div>
</template>
