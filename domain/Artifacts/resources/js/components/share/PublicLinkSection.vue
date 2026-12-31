<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ProcessProgressBar from "@components/feedback/ProcessProgressBar.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { ArtifactShareData, ReleaseReviewData } from "@generated/types/artifacts";
import { rememberShare } from "@shared/shareReturn";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useDialog } from "@shared/useDialog";
import { useViewerEvent } from "@shared/useViewerEvent";
import { useIssueLink } from "../../composables/useIssueLink";
import LinkStatus from "./LinkStatus.vue";
import NewLink from "./NewLink.vue";
import ShareTunnel from "./ShareTunnel.vue";

/**
 * The public link of an artifact, whole: what to turn on for it, making it in one press, and the link it has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: ArtifactShareData;
}>();

const LIFETIMES = [
    { value: "1", label: translate("artifacts.frontend.review.day") },
    { value: "7", label: translate("artifacts.frontend.review.week") },
    { value: "30", label: translate("artifacts.frontend.review.month") },
    { value: "90", label: translate("artifacts.frontend.review.quarter") },
];

// ----------[ State ]----------

const lifetime = ref("7");
const asked = ref<number | null>(null);
const form = useForm({});

// ----------[ Composables ]----------

const { opened, close, reload } = useDialog();
const { status, refusal, link, create, retry, forgetAfter } = useIssueLink();
const { copy: copyToClipboard } = useCopy();

// ----------[ Computed ]----------

const review = computed(() => props.content.review);

const own = computed(() => {
    const copy = review.value?.copy;

    return copy && copy.isMine && copy.version === review.value?.version && copy.origin === review.value.address
        ? copy
        : null;
});

const isPreparing = computed(
    () => (asked.value !== null && own.value?.state !== "failed") || own.value?.state === "preparing",
);

const problem = computed(() => Object.values(form.errors)[0]);

const progress = computed(() => ({
    step: 1,
    percentage: props.content.total ? Math.floor((props.content.drawn / props.content.total) * 100) : 0,
}));

const press = computed(() => {
    if (!props.content.address) return props.content.setUpHref ? "setUp" : "none";
    if (review.value?.isOff) return review.value.turnOn?.href ? "turnOn" : "none";

    return review.value && !isPreparing.value ? "create" : "none";
});

const makeLabel = computed(() => {
    if (own.value?.state === "failed") return translate("artifacts.frontend.review.retry");

    return review.value?.link
        ? translate("artifacts.frontend.review.replace_link")
        : translate("artifacts.frontend.review.create");
});

// ----------[ Watchers ]----------

watch(own, goOn);
watch(() => review.value?.generation ?? 0, forgetAfter);

// ----------[ Lifecycle ]----------

for (const event of props.content.followed) {
    useViewerEvent(event, readAgain);
}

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
    reload({ only: ["section"] });
}

function send(href: string): void {
    form.post(href, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => readAgain(),
        onError: () => (asked.value = null),
    });
}

function make(): void {
    const days = Number(lifetime.value);

    if (own.value?.state === "ready") {
        void issue(own.value, days);

        return;
    }

    const action = review.value?.copy?.discard ?? review.value?.prepare;

    if (!action?.href) return;

    asked.value = days;
    send(action.href);
}

function goOn(copy: ReleaseReviewData | null): void {
    if (asked.value === null || copy === null) return;

    if (copy.state === "ready") void issue(copy, asked.value);
    else if (copy.state === "failed") asked.value = null;
}

async function issue(copy: ReleaseReviewData, days: number): Promise<void> {
    const shown = review.value;

    if (!shown || copy.manifest === null) return;

    asked.value = null;

    const isReplacing = shown.link !== null;
    const made = await create({
        href: shown.issueHref,
        releaseId: copy.id,
        manifestHash: copy.manifest,
        origin: copy.origin,
        generation: shown.generation,
        lifetime: days,
    });

    if (made !== null && isReplacing) await copyToClipboard(made);

    readAgain();
}

async function tryAgain(): Promise<void> {
    await retry();
    readAgain();
}

function setUp(): void {
    if (!props.content.setUpHref || !opened.value) return;

    rememberShare(opened.value.reference, props.content.newest);
    close();
    router.visit(props.content.setUpHref);
}
</script>

<template>
    <section class="flex flex-col gap-3 px-4 pt-3 pb-4" data-public-link>
        <template v-if="!review">
            <p class="m-0 text-field text-text-2" data-share-publish-first>
                {{ translate("artifacts.frontend.share.publish_first") }}
            </p>
        </template>
        <template v-else>
            <template v-if="review.link || review.isEndedByUpdate">
                <LinkStatus :review="review" @changed="readAgain" />
            </template>
            <template v-if="link">
                <NewLink :link="link" />
            </template>
        </template>
        <template v-if="!content.address">
            <p class="m-0 text-field text-text-2" data-no-public-address>
                {{ translate("artifacts.frontend.share.no_address") }}
            </p>
            <template v-if="content.tunnels.length > 0 || content.setUpHref">
                <p class="m-0 text-small text-text-3" data-share-provider>
                    {{ translate("artifacts.frontend.share.provider") }}
                </p>
            </template>
            <template v-for="tunnel in content.tunnels" :key="tunnel.key">
                <ShareTunnel :tunnel="tunnel" />
            </template>
            <template v-if="content.restriction">
                <p class="m-0 text-field text-text-2" data-setup-restricted>{{ content.restriction }}</p>
            </template>
        </template>
        <template v-else-if="review?.isOff">
            <p class="m-0 text-field text-text-2" data-links-off>
                {{ review.offReason ?? translate("artifacts.frontend.review.off") }}
            </p>
        </template>
        <template v-else-if="review">
            <div class="flex flex-wrap items-center gap-2.5" data-link-lifetime>
                <span class="text-small text-text-3">{{ translate("artifacts.frontend.review.lifetime") }}</span>
                <SegmentedControl
                    v-model="lifetime"
                    :label="translate('artifacts.frontend.review.lifetime')"
                    :items="LIFETIMES"
                />
            </div>
            <template v-if="own?.state === 'failed'">
                <p class="m-0 text-field text-danger" role="alert" data-release-fault>{{ own.fault }}</p>
            </template>
            <template v-if="isPreparing">
                <p class="m-0" role="status" data-release-preparing>
                    <ProcessProgressBar
                        :progress="progress"
                        :note="
                            translate('artifacts.frontend.review.preparing', {
                                drawn: content.drawn,
                                total: content.total,
                            })
                        "
                        is-whole
                    />
                </p>
            </template>
            <details class="text-small text-text-3" data-share-goes-out>
                <summary class="cursor-pointer">{{ content.goesOut }}</summary>
                <ul class="m-0 mt-1.5 flex list-disc flex-col gap-0.5 pl-5">
                    <li>{{ translate("artifacts.frontend.review.saved_copies") }}</li>
                    <li>{{ translate("artifacts.frontend.review.hidden") }}</li>
                    <li>{{ translate("artifacts.frontend.share.warning") }}</li>
                </ul>
            </details>
        </template>
        <template v-if="problem">
            <p class="m-0 text-field text-danger" role="alert" data-link-problem>{{ problem }}</p>
        </template>
        <template v-if="status === 'unconfirmed'">
            <p class="m-0 text-field text-tone-warn" role="status" data-link-create-unconfirmed>
                {{ translate("artifacts.frontend.review.create_failed") }}
            </p>
            <SecondaryButton class="self-start" data-link-retry @click="tryAgain">
                {{ translate("artifacts.frontend.review.retry") }}
            </SecondaryButton>
        </template>
        <template v-if="status === 'refused'">
            <p class="m-0 text-field text-danger" role="alert" data-link-refused>{{ refusal }}</p>
        </template>
        <StepButtons>
            <SwitchCase :value="press">
                <template #setUp>
                    <PrimaryButton data-set-up-tunnel @click="setUp">
                        {{ translate("artifacts.frontend.share.set_up") }}
                    </PrimaryButton>
                </template>
                <template #turnOn>
                    <PrimaryButton
                        :pending="form.processing"
                        data-links-turn-on
                        @click="send(review?.turnOn?.href ?? '')"
                    >
                        {{ translate("artifacts.frontend.review.turn_on") }}
                    </PrimaryButton>
                </template>
                <template #create>
                    <PrimaryButton :pending="status === 'sending'" data-link-create @click="make">
                        {{ makeLabel }}
                    </PrimaryButton>
                </template>
            </SwitchCase>
        </StepButtons>
    </section>
</template>
