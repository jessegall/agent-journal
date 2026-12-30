<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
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
import { useCopy } from "@shared/useCopy";
import { translate } from "@shared/translate";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";
import LinkApproval from "../../components/share/LinkApproval.vue";
import LinkStatus from "../../components/share/LinkStatus.vue";
import NewLink from "../../components/share/NewLink.vue";
import ReleaseReview from "../../components/share/ReleaseReview.vue";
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

// ----------[ State ]----------

const isTurningOn = ref(false);

/** The manifest the person has looked at whole, once they have. */
const reviewed = ref<string | null>(null);

// ----------[ Composables ]----------

const { status, refusal, link, create, retry, forgetAfter } = useIssueLink();
const { copy } = useCopy();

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
    router.reload({ only: ["review"] });
}

function turnOn(href: string): void {
    isTurningOn.value = true;
    router.post(href, {}, { preserveState: true, preserveScroll: true, onFinish: () => (isTurningOn.value = false) });
}

/** Asks for the link of the copy that was looked at; one that replaces another is copied at once. */
async function approve(lifetime: number): Promise<void> {
    const release = own.value;

    if (!release || reviewed.value === null) return;

    const isReplacing = props.review.link !== null;
    const made = await create({
        href: props.review.issueHref,
        releaseId: release.id,
        manifestHash: reviewed.value,
        origin: release.origin,
        generation: props.review.generation,
        lifetime,
    });

    if (made !== null && isReplacing) await copy(made);
}

async function tryAgain(): Promise<void> {
    await retry();
}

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
                <template v-if="review.isOff">
                    <p class="m-0 text-text-2" data-links-off>
                        {{ review.offReason ?? translate("artifacts.frontend.review.off") }}
                    </p>
                    <template v-if="review.turnOnHref">
                        <PrimaryButton
                            class="self-start"
                            :pending="isTurningOn"
                            data-links-turn-on
                            @click="turnOn(review.turnOnHref)"
                        >
                            {{
                                isTurningOn
                                    ? translate("artifacts.frontend.review.turning_on")
                                    : translate("artifacts.frontend.review.turn_on")
                            }}
                        </PrimaryButton>
                    </template>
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
                <template v-if="review.address && !review.isOff">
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
                                    :is-sending="status === 'sending'"
                                    @approve="approve"
                                />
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
                <template v-if="status === 'unconfirmed'">
                    <p class="m-0 text-tone-warn" role="status" data-link-create-unconfirmed>
                        {{ translate("artifacts.frontend.review.create_failed") }}
                    </p>
                    <SecondaryButton class="self-start" data-link-retry @click="tryAgain">
                        {{ translate("artifacts.frontend.review.retry") }}
                    </SecondaryButton>
                </template>
                <template v-if="status === 'refused'">
                    <p class="m-0 text-danger" role="alert" data-link-refused>{{ refusal }}</p>
                </template>
            </div>
        </div>
    </div>
</template>
