<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type {
    ArtifactHeadData,
    ArtifactLineData,
    ArtifactReviewData,
    ReleaseWordsData,
} from "@generated/types/artifacts";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import ReleaseReview from "../../components/share/ReleaseReview.vue";

/**
 * Where sharing of one version by link stands, with the review of its frozen copy.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    review: ArtifactReviewData;
    words?: ReleaseWordsData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

/** The review that is the person's own of this very version, if that is the one that is open. */
const own = computed(() => {
    const { copy, version } = props.review;

    return copy !== null && copy.isMine && copy.version === version ? copy : null;
});

/** A review that stands in the way of one of this version. */
const inTheWay = computed(() =>
    own.value === null && props.review.copy !== null && props.review.copy.state !== "failed" ? props.review.copy : null,
);

/** Where the person's own review of this version stands. */
const mine = computed(() => own.value?.state ?? "none");

// ----------[ Methods ]----------

function prepare(replaces: string | null = null): void {
    const sent: { version: typeof props.review.version; replaces?: string } = { version: props.review.version };

    if (replaces !== null) sent.replaces = replaces;

    router.post(props.review.prepareHref, sent, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-share>
        <ArtifactHeader :head="head" :line="line" open="history" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="min-h-0 flex-1 overflow-auto">
            <div class="mx-auto flex w-full max-w-160 flex-col gap-3 p-4">
                <div class="flex flex-col gap-1">
                    <p class="m-0 wrap-anywhere">
                        {{ review.address ?? translate("artifacts.frontend.share.no_address") }}
                    </p>
                    <template v-if="review.linkEndsAt">
                        <p class="m-0 text-text-2">
                            {{
                                translate("artifacts.frontend.review.link_ends", { date: dateTime(review.linkEndsAt) })
                            }}
                        </p>
                    </template>
                    <template v-else-if="review.isEndedByUpdate">
                        <p class="m-0 text-text-2" data-link-ended-by-update>
                            {{ translate("artifacts.frontend.review.ended_by_update") }}
                        </p>
                    </template>
                    <template v-else>
                        <p class="m-0 text-text-2">{{ translate("artifacts.frontend.review.no_link") }}</p>
                    </template>
                    <template v-if="review.limitResetsAt">
                        <p class="m-0 text-text-2">
                            {{ translate("artifacts.frontend.review.limit", { date: dateTime(review.limitResetsAt) }) }}
                        </p>
                    </template>
                </div>
                <template v-if="review.address">
                    <SwitchCase :value="mine">
                        <template #ready>
                            <template v-if="own">
                                <ReleaseReview :key="own.id" :copy="own" :words="words" />
                                <SecondaryButton class="self-start" data-release-discard @click="prepare(own.id)">
                                    {{ translate("artifacts.frontend.review.discard") }}
                                </SecondaryButton>
                            </template>
                        </template>
                        <template #preparing>
                            <p class="m-0 text-text-2" data-release-preparing>
                                {{ translate("artifacts.frontend.review.getting_ready") }}
                            </p>
                            <SecondaryButton class="self-start" data-release-discard @click="prepare(own?.id)">
                                {{ translate("artifacts.frontend.review.discard") }}
                            </SecondaryButton>
                        </template>
                        <template #failed>
                            <p class="m-0 text-danger" data-release-fault>{{ own?.fault }}</p>
                            <PrimaryButton class="self-start" data-release-start @click="prepare()">
                                {{ translate("artifacts.frontend.review.again") }}
                            </PrimaryButton>
                        </template>
                        <template #default>
                            <template v-if="inTheWay">
                                <p class="m-0 text-text-2" data-release-busy>
                                    {{ translate("artifacts.frontend.review.busy") }}
                                </p>
                                <SecondaryButton class="self-start" data-release-discard @click="prepare(inTheWay.id)">
                                    {{ translate("artifacts.frontend.review.discard") }}
                                </SecondaryButton>
                            </template>
                            <template v-else>
                                <PrimaryButton class="self-start" data-release-start @click="prepare()">
                                    {{ translate("artifacts.frontend.review.start", { version: review.version }) }}
                                </PrimaryButton>
                            </template>
                        </template>
                    </SwitchCase>
                </template>
            </div>
        </div>
    </div>
</template>
