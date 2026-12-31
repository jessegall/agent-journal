<script setup lang="ts">
import { computed, watch } from "vue";
import DangerOutlineButton from "@components/button/DangerOutlineButton.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ArtifactReviewData } from "@generated/types/artifacts";
import { dateTime, dateTimeWithOffset } from "@shared/format";
import { translate } from "@shared/translate";
import { useEndLink } from "../../composables/useEndLink";

/**
 * The link an artifact has: what it shows, where, until when and whether it opens now, with the way to end it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    review: ArtifactReviewData;
}>();

const emit = defineEmits<{
    changed: [];
}>();

// ----------[ Composables ]----------

const { status, end } = useEndLink(
    () => props.review.endHref,
    () => props.review.generation,
    () => props.review.link !== null,
);

// ----------[ Computed ]----------

const absence = computed(() => {
    if (status.value === "ended") return "ended";

    return props.review.isEndedByUpdate ? "update" : "none";
});

// ----------[ Watchers ]----------

watch(status, (current) => {
    if (current === "ended" || current === "changed") emit("changed");
});
</script>

<template>
    <div class="flex flex-col gap-1" data-link-status>
        <template v-if="review.link">
            <p class="m-0 text-text">
                {{ translate("artifacts.frontend.review.link_shows", { version: review.link.version }) }}
            </p>
            <p class="m-0 wrap-anywhere text-text-2" data-link-origin>{{ review.link.origin }}</p>
            <p class="m-0 text-text-2" data-link-ends>
                {{
                    translate("artifacts.frontend.review.link_ends", { date: dateTimeWithOffset(review.link.endsAt) })
                }}
            </p>
            <p class="m-0 text-text-2" data-link-shared-by>
                {{ translate("artifacts.frontend.review.made_by", { name: review.link.sharedBy }) }}
            </p>
            <template v-if="review.link.isTemporary">
                <p class="m-0 text-text-2" data-link-temporary>
                    {{ translate("artifacts.frontend.review.temporary") }}
                </p>
            </template>
            <template v-if="review.link.isPaused">
                <p class="m-0 text-tone-warn" data-link-paused>{{ translate("artifacts.frontend.review.paused") }}</p>
            </template>
            <template v-if="review.limitResetsAt">
                <p class="m-0 text-text-2">
                    {{ translate("artifacts.frontend.review.limit", { date: dateTime(review.limitResetsAt) }) }}
                </p>
            </template>
            <DangerOutlineButton class="mt-1 self-start" :pending="status === 'ending'" data-link-end @click="end">
                {{ translate("artifacts.frontend.review.end") }}
            </DangerOutlineButton>
        </template>
        <template v-else>
            <SwitchCase :value="absence">
                <template #ended>
                    <p class="m-0 text-text-2" data-link-ended>{{ translate("artifacts.frontend.review.ended") }}</p>
                </template>
                <template #update>
                    <p class="m-0 text-text-2" data-link-ended-by-update>
                        {{ translate("artifacts.frontend.review.ended_by_update") }}
                    </p>
                </template>
                <template #none>
                    <p class="m-0 text-text-2">{{ translate("artifacts.frontend.review.no_link") }}</p>
                </template>
            </SwitchCase>
        </template>
        <SwitchCase :value="status">
            <template #unconfirmed>
                <p class="m-0 text-tone-warn" role="status" data-link-unconfirmed>
                    {{ translate("artifacts.frontend.review.end_unconfirmed") }}
                </p>
            </template>
            <template #signed_out>
                <p class="m-0 text-danger" role="alert" data-link-not-ended>
                    {{ translate("artifacts.frontend.review.not_ended") }}
                </p>
            </template>
            <template #changed>
                <p class="m-0 text-tone-warn" role="status" data-link-changed>
                    {{ translate("artifacts.frontend.review.changed") }}
                </p>
            </template>
        </SwitchCase>
    </div>
</template>
