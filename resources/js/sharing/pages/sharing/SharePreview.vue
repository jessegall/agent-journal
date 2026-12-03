<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import PageHeader from "@library/PageHeader";
import { dateTime } from "@library/format";
import type { SharePreviewPage } from "@library/CoreTypes";
import SharePreviewPart from "./SharePreviewPart.vue";
import HintText from "@library/HintText";

/**
 * The owner's preview of sharing one record: what the gateway provider can see, in plain words, above the choice of
 * linked records, which the preview saves and confirms into a share, an approval or an update.
 */
const props = defineProps<{ preview: NonNullable<SharePreviewPage["preview"]> }>();

setLayoutProps({ title: `Share ${props.preview.rootTitle}` });

const BEFORE_YOU_SHARE = [
    "The gateway provider can see the public address and everything this share shows.",
    "Turning off traffic inspection does not hide the content from the provider.",
    "This machine and the share service must keep running for the link to work.",
];
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader :title="`Share ${preview.rootTitle}`" />
        <div class="space-y-4 px-4 pb-4">
            <template v-if="preview.savedPreview">
                <HintText>
                    Preview saved; it can be confirmed until
                    <time :datetime="preview.savedPreview.expiresAt">{{
                        dateTime(preview.savedPreview.expiresAt)
                    }}</time>
                </HintText>
            </template>
            <section class="space-y-1 rounded-card border border-line p-3" data-before-you-share>
                <h2 class="font-medium">Before you share</h2>
                <template v-for="line in BEFORE_YOU_SHARE" :key="line"
                    ><p>{{ line }}</p></template
                >
            </section>
            <SharePreviewPart v-bind="preview" />
        </div>
    </div>
</template>
