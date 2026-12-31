<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import HealthMark from "@components/health/HealthMark.vue";
import { messageTime, span } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { useQuietPost } from "@shared/useQuietPost";
import HealthCauseCard from "./HealthCauseCard.vue";
import HealthCauseList from "./HealthCauseList.vue";
import HealthChart from "./HealthChart.vue";
import HealthRelatedLinks from "./HealthRelatedLinks.vue";
import ResourceRestartDialog from "./ResourceRestartDialog.vue";
import type { HealthMeasurePanelData, HealthStatus } from "@/generated/types/core";

/**
 * One measure of the journal's health in the panel beside the section: its value, since when it is over or near its
 * limit, how it went, what it likely comes from with the way to act on it, and what is slower because of it. An alert can
 * be kept quiet for an hour at the bottom.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    healthMeasure: HealthMeasurePanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

const STATE_COLORS: Record<HealthStatus, string> = {
    over: "text-danger-text",
    near: "text-tone-warn",
    ignored: "text-text-3",
    fine: "text-text-3",
};

// ----------[ State ]----------

const isAsking = ref(false);

// ----------[ Composables ]----------

const now = useNow();
const { isSending, send } = useQuietPost();

// ----------[ Computed ]----------

const restartOffer = computed(() => props.healthMeasure.restart);

const measure = computed(() => props.healthMeasure.measure);
const isLoud = computed(() => measure.value.state === "over" || measure.value.state === "near");
const isMeasured = computed(() => measure.value.points.some((point) => point !== null));

const likelyCause = computed(() => {
    if (measure.value.since === null || props.healthMeasure.lead !== null) return null;

    return props.healthMeasure.causes[0] ?? null;
});

const furtherCauses = computed(() =>
    likelyCause.value === null ? props.healthMeasure.causes : props.healthMeasure.causes.slice(1),
);

const furtherLabel = computed(() =>
    likelyCause.value === null
        ? translate("core.frontend.pages.settings.health.most")
        : translate("core.frontend.pages.settings.health.also"),
);

const stateLine = computed(() => {
    const { ignoredUntil, since, state } = measure.value;

    if (ignoredUntil !== null) {
        return translate("core.frontend.pages.settings.health.ignored_until", {
            time: messageTime(ignoredUntil, now.value),
        });
    }

    if (since === null) return translate("core.frontend.pages.settings.health.fine");

    const key =
        state === "near"
            ? "core.frontend.pages.settings.health.near_since"
            : "core.frontend.pages.settings.health.over_since";

    return translate(key, { time: messageTime(since, now.value), span: span(since, now.value) });
});

const footerHref = computed(() => props.healthMeasure.ignoreHref ?? props.healthMeasure.resumeHref);

const footerAction = computed(() =>
    props.healthMeasure.resumeHref === null
        ? translate("core.frontend.shell.health.ignore")
        : translate("core.frontend.pages.settings.health.undo"),
);

const endsLine = computed(() =>
    measure.value.isNoneAllowed
        ? translate("core.frontend.pages.settings.health.ends_at_none")
        : translate("core.frontend.pages.settings.health.ends_below", { limit: measure.value.limit }),
);

// ----------[ Methods ]----------

function restart(href: string): void {
    isAsking.value = false;
    send(href);
}
</script>

<template>
    <section class="absolute inset-0 flex min-h-0 flex-col" data-health-panel>
        <div class="flex min-h-0 flex-1 flex-col gap-4.5 overflow-y-auto px-4 pt-1 pb-4 *:flex-none" scroll-region>
            <div>
                <p class="text-[30px] leading-[1.1] font-medium tracking-[-0.01em] text-text tabular-nums">
                    {{ healthMeasure.valueOfTotal }}
                </p>
                <p
                    class="mt-1.5 flex items-center gap-1.5 text-small tabular-nums"
                    :class="STATE_COLORS[measure.state]"
                    data-health-state
                >
                    <template v-if="isLoud">
                        <HealthMark :state="measure.state" />
                    </template>
                    {{ stateLine }}
                </p>
                <template v-if="isMeasured">
                    <HealthChart :panel="healthMeasure" :now="now" />
                </template>
            </div>
            <template v-if="healthMeasure.lead">
                <HealthRelatedLinks
                    :label="translate('core.frontend.pages.settings.health.likely_cause')"
                    :measures="[healthMeasure.lead]"
                    :now="now"
                />
            </template>
            <template v-else-if="likelyCause">
                <HealthCauseCard :cause="likelyCause" />
            </template>
            <template v-if="furtherCauses.length > 0">
                <HealthCauseList :label="furtherLabel" :causes="furtherCauses" />
            </template>
            <template v-if="restartOffer">
                <SecondaryButton size="touch" data-health-restart @click="isAsking = true">
                    {{ translate("core.frontend.pages.settings.resources.restart.confirm") }}
                </SecondaryButton>
            </template>
            <template v-if="healthMeasure.slowed.length > 0">
                <HealthRelatedLinks
                    :label="translate('core.frontend.pages.settings.health.slower')"
                    :measures="healthMeasure.slowed"
                    :now="now"
                />
            </template>
        </div>
        <template v-if="footerHref">
            <footer
                class="flex min-h-12 flex-none items-center gap-2 border-t border-line px-4 py-2 text-small text-text-3 tabular-nums"
                data-health-footer
            >
                <span class="min-w-0 flex-1 truncate">
                    {{ endsLine }}
                </span>
                <SecondaryButton size="touch" :pending="isSending" data-health-quiet @click="send(footerHref)">
                    {{ footerAction }}
                </SecondaryButton>
            </footer>
        </template>
        <template v-if="restartOffer">
            <ResourceRestartDialog
                :open="isAsking"
                :projects="restartOffer.projects"
                @close="isAsking = false"
                @confirm="restart(restartOffer.href)"
            />
        </template>
    </section>
</template>
