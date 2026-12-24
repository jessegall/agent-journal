<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { PluginRunReviewData, RemarkWeight } from "@generated/types/plugins";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * What an agent wrote about a check, apart from its findings: who it was and where it stands, its closing line and its
 * remarks, each with its file and line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    review: PluginRunReviewData;
    pending: boolean;
}>();

const emit = defineEmits<{
    stop: [href: string];
}>();

const WEIGHTS: Record<RemarkWeight, string> = {
    high: translate("plugins.frontend.run_review.high"),
    medium: translate("plugins.frontend.run_review.medium"),
    low: translate("plugins.frontend.run_review.low"),
};

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const line = computed(() =>
    [
        props.review.agent,
        props.review.model,
        dayTime(props.review.at, now.value),
        translate("plugins.frontend.run_review.time", { time: props.review.time }),
    ].join(" · "),
);

const isBlank = computed(() => props.review.state === "given" && props.review.remarks.length === 0);
</script>

<template>
    <section :aria-label="translate('plugins.frontend.run_review.review')" class="pb-6" data-finding-review>
        <header class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 sm:px-6">
            <div class="min-w-0 flex-1">
                <StateBadge v-bind="review.label" />
                <p class="m-0 text-small wrap-anywhere text-text-3 tabular-nums">
                    {{ line }}
                </p>
            </div>
            <template v-if="review.chatHref">
                <Link :href="review.chatHref" class="text-small text-text-2 hover:text-text" data-finding-review-chat>
                    {{ translate("plugins.frontend.run_review.open_chat") }}
                </Link>
            </template>
            <template v-if="review.stopHref">
                <SecondaryButton :pending="pending" data-finding-review-stop @click="emit('stop', review.stopHref)">
                    {{ translate("plugins.frontend.run_review.stop") }}
                </SecondaryButton>
            </template>
        </header>
        <template v-if="review.summary">
            <p class="m-0 max-w-180 px-4 pb-4 text-body wrap-anywhere text-text sm:px-6" data-finding-review-summary>
                {{ review.summary }}
            </p>
        </template>
        <ul class="m-0 list-none divide-y divide-line border-t border-line p-0">
            <template v-for="(remark, index) in review.remarks" :key="index">
                <li class="flex items-start gap-3 px-4 py-2.5 sm:px-6" data-finding-remark>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-mono text-small text-text" :title="remark.path">
                            {{ remark.line === 0 ? remark.path : `${remark.path}:${remark.line}` }}
                        </span>
                        <span class="block text-small wrap-anywhere text-text-2">{{ remark.text }}</span>
                    </span>
                    <span
                        class="flex-none text-small"
                        :class="remark.weight === 'high' ? 'text-tone-warn' : 'text-text-3'"
                    >
                        {{ WEIGHTS[remark.weight] }}
                    </span>
                </li>
            </template>
        </ul>
        <template v-if="isBlank">
            <p class="m-0 px-4 py-4 text-body text-text-3 sm:px-6">
                {{ translate("plugins.frontend.run_review.none") }}
            </p>
        </template>
    </section>
</template>
