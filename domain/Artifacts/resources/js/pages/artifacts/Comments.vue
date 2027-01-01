<script setup lang="ts">
import PageComponent from "@components/layout/PageComponent.vue";
import type { ArtifactHeadData, ArtifactLineData, VisitorCommentData } from "@generated/types/artifacts";
import type { RecordCommentsData } from "@generated/types/comments";
import type { PageActionData, ReaderTitleExtensionData } from "@generated/types/core";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import VisitorComments from "../../components/VisitorComments.vue";

/**
 * The comments on an artifact as a whole.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    comments: RecordCommentsData;
    visitorComments: VisitorCommentData[];
    removeAllVisitorComments: PageActionData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-comments>
        <ArtifactHeader :head="head" :line="line" open="comments" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="min-h-0 flex-1 overflow-auto p-4" scroll-region>
            <div class="mx-auto max-w-160">
                <VisitorComments :comments="visitorComments" :remove-all="removeAllVisitorComments" />
                <PageComponent :named="comments.component" :part="comments" :text="null" />
            </div>
        </div>
    </div>
</template>
