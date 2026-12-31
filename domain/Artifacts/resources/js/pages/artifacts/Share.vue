<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type {
    ArtifactHeadData,
    ArtifactLineData,
    ArtifactReviewData,
    ReleaseWordsData,
} from "@generated/types/artifacts";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import LinkStatus from "../../components/share/LinkStatus.vue";
import NewLink from "../../components/share/NewLink.vue";
import ReviewSteps from "../../components/share/ReviewSteps.vue";
import ShareLinksOff from "../../components/share/ShareLinksOff.vue";
import { useIssueLink } from "../../composables/useIssueLink";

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

// ----------[ Composables ]----------

const { status, refusal, link, create, retry, forgetAfter } = useIssueLink();
const { copy } = useCopy();

// ----------[ Computed ]----------

const canReview = computed(() => props.review.address !== null && !props.review.isOff);

// ----------[ Watchers ]----------

watch(() => props.review.generation, forgetAfter);

// ----------[ Lifecycle ]----------

onMounted(() => {
    window.addEventListener("focus", readAgain);
    window.addEventListener("online", readAgain);
});

onBeforeUnmount(() => {
    window.removeEventListener("focus", readAgain);
    window.removeEventListener("online", readAgain);
});

// ----------[ Methods ]----------

function readAgain(): void {
    reloadProps({ only: ["review"] });
}

async function approve(lifetime: number, manifest: string): Promise<void> {
    const release = props.review.copy;

    if (release === null) return;

    const isReplacing = props.review.link !== null;
    const made = await create({
        href: props.review.issueHref,
        releaseId: release.id,
        manifestHash: manifest,
        origin: release.origin,
        generation: props.review.generation,
        lifetime,
    });

    if (made !== null && isReplacing) await copy(made);
}

async function tryAgain(): Promise<void> {
    await retry();
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-share>
        <ArtifactHeader :head="head" :line="line" open="history" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="min-h-0 flex-1 overflow-auto">
            <div class="mx-auto flex w-full max-w-160 flex-col gap-3 p-4">
                <template v-if="review.isOff">
                    <ShareLinksOff :review="review" />
                </template>
                <template v-if="!review.link && !review.isOff">
                    <p class="m-0 wrap-anywhere">
                        {{ review.address ?? translate("artifacts.frontend.share.no_address") }}
                    </p>
                </template>
                <LinkStatus :key="review.endHref" :review="review" />
                <template v-if="review.tunnelAllowance">
                    <p class="m-0 text-small text-text-3" data-link-tunnel-allowance>
                        {{ translate("artifacts.frontend.review.tunnel_allowance", { size: review.tunnelAllowance }) }}
                    </p>
                </template>
                <template v-if="link">
                    <NewLink :link="link" />
                </template>
                <template v-if="canReview">
                    <ReviewSteps
                        :review="review"
                        :words="words"
                        :is-sending="status === 'sending'"
                        @approve="approve"
                    />
                </template>
                <SwitchCase :value="status">
                    <template #unconfirmed>
                        <p class="m-0 text-tone-warn" role="status" data-link-create-unconfirmed>
                            {{ translate("artifacts.frontend.review.create_failed") }}
                        </p>
                        <SecondaryButton class="self-start" data-link-retry @click="tryAgain">
                            {{ translate("artifacts.frontend.review.retry") }}
                        </SecondaryButton>
                    </template>
                    <template #refused>
                        <p class="m-0 text-danger" role="alert" data-link-refused>{{ refusal }}</p>
                    </template>
                </SwitchCase>
            </div>
        </div>
    </div>
</template>
