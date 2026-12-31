<script setup lang="ts">
import { computed, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ArtifactReviewData, ReleaseWordsData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import LinkApproval from "./LinkApproval.vue";
import ReleaseReview from "./ReleaseReview.vue";

/**
 * The review of the frozen copy of one version, from its start to the approval of its link.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    review: ArtifactReviewData;
    words?: ReleaseWordsData[];
    isSending: boolean;
}>();

const emit = defineEmits<{
    approve: [lifetime: number, manifest: string];
}>();

// ----------[ State ]----------

const reviewed = ref<string | null>(null);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const own = computed(() => {
    const { copy, version } = props.review;

    return copy !== null && copy.isMine && copy.version === version ? copy : null;
});

const inTheWay = computed(() =>
    own.value === null && props.review.copy !== null && props.review.copy.state !== "failed" ? props.review.copy : null,
);

const mine = computed(() => own.value?.state ?? "none");

// ----------[ Methods ]----------

function approve(lifetime: number): void {
    if (reviewed.value !== null) emit("approve", lifetime, reviewed.value);
}
</script>

<template>
    <SwitchCase :value="mine">
        <template #ready>
            <template v-if="own">
                <ReleaseReview
                    :key="own.id"
                    :copy="own"
                    :words="words"
                    @reviewed="(manifest) => (reviewed = manifest)"
                />
                <LinkApproval
                    :is-reviewed="reviewed !== null"
                    :is-replacing="review.link !== null"
                    :is-sending="isSending"
                    @approve="approve"
                />
                <SecondaryButton class="self-start" data-release-discard @click="choose(own.discard)">
                    {{ translate("artifacts.frontend.review.discard") }}
                </SecondaryButton>
            </template>
        </template>
        <template #preparing>
            <p class="m-0 text-text-2" data-release-preparing>
                {{ translate("artifacts.frontend.review.getting_ready") }}
            </p>
            <template v-if="own">
                <SecondaryButton class="self-start" data-release-discard @click="choose(own.discard)">
                    {{ translate("artifacts.frontend.review.discard") }}
                </SecondaryButton>
            </template>
        </template>
        <template #failed>
            <p class="m-0 text-danger" data-release-fault>{{ own?.fault }}</p>
            <PrimaryButton class="self-start" data-release-start @click="choose(review.prepare)">
                {{ translate("artifacts.frontend.review.again") }}
            </PrimaryButton>
        </template>
        <template #default>
            <template v-if="inTheWay">
                <p class="m-0 text-text-2" data-release-busy>{{ translate("artifacts.frontend.review.busy") }}</p>
                <SecondaryButton class="self-start" data-release-discard @click="choose(inTheWay.discard)">
                    {{ translate("artifacts.frontend.review.discard") }}
                </SecondaryButton>
            </template>
            <template v-else>
                <PrimaryButton class="self-start" data-release-start @click="choose(review.prepare)">
                    {{
                        review.link
                            ? translate("artifacts.frontend.review.replace_link")
                            : translate("artifacts.frontend.review.start")
                    }}
                </PrimaryButton>
            </template>
        </template>
    </SwitchCase>
</template>
