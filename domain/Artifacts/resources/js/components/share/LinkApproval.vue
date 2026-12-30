<script setup lang="ts">
import { ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";

/**
 * How long a link opens, and the press that makes it of the copy once every frame of that copy was looked at.
 */

// ----------[ Setup ]----------

defineProps<{
    isReviewed: boolean;
    isReplacing: boolean;
    isSending: boolean;
}>();

const emit = defineEmits<{
    approve: [lifetime: number];
}>();

const LIFETIMES = [
    { value: "1", label: translate("artifacts.frontend.review.day") },
    { value: "7", label: translate("artifacts.frontend.review.week") },
    { value: "30", label: translate("artifacts.frontend.review.month") },
];

// ----------[ State ]----------

const lifetime = ref("7");
</script>

<template>
    <div class="flex flex-col gap-2" data-link-approval>
        <p class="m-0 text-small text-text-3">{{ translate("artifacts.frontend.share.warning") }}</p>
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-small text-text-3">{{ translate("artifacts.frontend.review.lifetime") }}</span>
            <SegmentedControl
                v-model="lifetime"
                :label="translate('artifacts.frontend.review.lifetime')"
                :items="LIFETIMES"
            />
            <PrimaryButton
                :disabled="!isReviewed"
                :pending="isSending"
                data-link-create
                @click="emit('approve', Number(lifetime))"
            >
                {{
                    isReplacing
                        ? translate("artifacts.frontend.review.replace")
                        : translate("artifacts.frontend.review.create")
                }}
            </PrimaryButton>
        </div>
    </div>
</template>
