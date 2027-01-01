<script setup lang="ts">
import { computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { LineLook } from "@components/code/lineLook";
import { translate } from "@shared/translate";
import type { ImageProposalData } from "@generated/types/toolkits";

/**
 * A tool an agent proposed, under its name: its Dockerfile lines, who asks and why, which images get it, and the
 * buttons of a user who decides, with a field for why not.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    proposal: ImageProposalData;
}>();

const REASON_PLACEHOLDER = translate("toolkits.frontend.proposal.reason_placeholder");

// ----------[ State ]----------

const form = useForm({
    reason: "",
});

// ----------[ Computed ]----------

const looks = computed(() => {
    const { added, removed } = props.proposal.lines;

    return new Map<number, LineLook>([
        ...added.map((line): [number, LineLook] => [line, { tone: "added", sign: "+" }]),
        ...removed.map((line): [number, LineLook] => [line, { tone: "removed", sign: "-" }]),
    ]);
});

// ----------[ Methods ]----------

function decline(): void {
    const href = props.proposal.decline?.href;

    if (href) form.post(href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div data-image-proposal>
        <CodeLines
            class="px-3 py-2 text-[11.5px] leading-[1.6]"
            is-wrapped
            :code="proposal.lines.code"
            language="dockerfile"
            :looks="looks"
            data-proposal-lines
        />
        <div class="flex flex-col gap-1 px-3 pt-2 text-small wrap-anywhere">
            <template v-if="proposal.signsNote">
                <p class="text-tone-warn" data-proposal-signs>{{ proposal.signsNote }}</p>
            </template>
            <p class="text-text-2" data-proposal-reason>{{ proposal.reason }}</p>
            <p class="text-text-3" data-proposal-check>{{ proposal.checkLine }}</p>
            <p class="text-text-3" data-proposal-images>{{ proposal.imagesLine }}</p>
            <p class="text-text-3" data-proposal-available>{{ proposal.availability }}</p>
            <p class="text-text-3" data-proposal-downloads>{{ proposal.downloadsLine }}</p>
            <p class="text-text-3" data-proposal-asked>{{ proposal.askedLine }}</p>
            <template v-if="proposal.note">
                <p class="text-tone-warn" data-proposal-note>{{ proposal.note }}</p>
            </template>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 px-3 pt-2.5 pb-3">
            <template v-if="proposal.decline">
                <input
                    v-model="form.reason"
                    class="h-8 min-w-40 flex-1 rounded-card border border-border-3 bg-bg-2 px-2.5 text-small text-text"
                    maxlength="300"
                    :placeholder="REASON_PLACEHOLDER"
                    :aria-label="REASON_PLACEHOLDER"
                    data-proposal-why
                />
                <SecondaryButton size="small" data-proposal-decline @click="decline">
                    {{ proposal.decline.label }}
                </SecondaryButton>
            </template>
            <template v-if="proposal.approve">
                <PageActionButton :action="proposal.approve" is-primary data-proposal-approve />
            </template>
        </div>
    </div>
</template>
