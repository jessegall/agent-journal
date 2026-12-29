<script setup lang="ts">
import type { ArtifactHeadData, ArtifactLineData, ArtifactReviewData } from "@generated/types/artifacts";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";

/**
 * Where sharing of one version by link stands.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    review: ArtifactReviewData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-share>
        <ArtifactHeader :head="head" :line="line" open="history" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="mx-auto flex w-full max-w-160 flex-col gap-1 p-4">
            <p>{{ review.address ?? translate("artifacts.frontend.share.no_address") }}</p>
            <p v-if="review.linkEndsAt">
                {{ translate("artifacts.frontend.review.link_ends", { date: dateTime(review.linkEndsAt) }) }}
            </p>
            <p v-else>{{ translate("artifacts.frontend.review.no_link") }}</p>
        </div>
    </div>
</template>
