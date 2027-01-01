<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ProcessProgressBar from "@components/feedback/ProcessProgressBar.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import LinkOptions from "@components/share/LinkOptions.vue";
import LinkStatus from "@components/share/LinkStatus.vue";
import NewLink from "@components/share/NewLink.vue";
import ShownLink from "@components/share/ShownLink.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ArtifactShareData, ReleaseReviewData } from "@generated/types/artifacts";
import { digestOf, newSecret } from "@shared/secrets";
import { rememberShare } from "@shared/shareReturn";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useDialog } from "@shared/useDialog";
import { useIssueLink } from "@shared/useIssueLink";
import { useViewerEvent } from "@shared/useViewerEvent";
import GoesOut from "./GoesOut.vue";
import ShareTunnel from "@components/share/ShareTunnel.vue";

/**
 * The public link of an artifact, whole: what to turn on for it, making it in one press, and the link it has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: ArtifactShareData;
}>();

const PLAYS_FROM = 158;

// ----------[ State ]----------

const lifetime = ref("7");
const asked = ref<number | null>(null);
const withPassword = ref(props.content.sharing?.link?.asksPassword === true);
const wantsPlay = ref(false);
let previewing: Window | null = null;
const form = useForm({});

const previewForm = useForm({
    releaseId: "",
    previewDigest: "",
});

// ----------[ Composables ]----------

const { opened, close, reload } = useDialog();
const { status, refusal, link, password, create, retry, forgetAfter } = useIssueLink();
const { copy: copyToClipboard } = useCopy();

// ----------[ Computed ]----------

const sharing = computed(() => props.content.sharing);
const actions = computed(() => props.content.actions);

const own = computed(() => {
    const copy = props.content.copy;

    const versions = [actions.value?.version, props.content.inProgress?.finishedVersion];

    return copy && copy.isMine && versions.includes(copy.version) && copy.origin === sharing.value?.address
        ? copy
        : null;
});

const choice = computed(() => (own.value === null || own.value.state === "failed" ? props.content.inProgress : null));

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
    if (sharing.value?.isOff) return sharing.value.canTurnOn ? "turnOn" : "none";

    if (!sharing.value || isPreparing.value) return "none";

    return choice.value ? "choose" : "create";
});

const playing = computed(() => (sharing.value?.link?.canPlay ? sharing.value.link : null));
const offersPlay = computed(() => playing.value !== null || (props.content.canPlay && body.value === "open"));
const playsNext = computed(() => !playing.value && wantsPlay.value);

const preview = computed(() => {
    const link = playing.value;

    if (link ? link.isPreviewed : own.value?.isPreviewed) return "previewed";

    return browserPlays() ? "button" : "browser";
});

const body = computed(() => {
    if (!props.content.address) return "noAddress";
    if (sharing.value?.isOff) return "off";

    return sharing.value ? "open" : "none";
});

const makeLabel = computed(() => {
    if (own.value?.state === "failed") return translate("artifacts.frontend.review.retry");

    return sharing.value?.link
        ? translate("core.frontend.share.link.replace")
        : translate("core.frontend.share.link.create");
});

// ----------[ Watchers ]----------

watch(own, goOn);
watch(() => sharing.value?.generation ?? 0, forgetAfter);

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

function browserPlays(): boolean {
    const brands = (navigator as { userAgentData?: { brands: { brand: string; version: string }[] } }).userAgentData
        ?.brands;

    return brands?.some(({ brand, version }) => brand === "Chromium" && Number(version) >= PLAYS_FROM) === true;
}

function switchPlays(isOn: boolean): void {
    if (playing.value) send(actions.value?.plays.href ?? "");
    else wantsPlay.value = isOn;
}

function seePlay(): void {
    const tab = window.open("about:blank", "_blank");

    if (!tab) return;

    tab.opener = null;

    const link = playing.value;

    if (link) void openPreview({ id: link.releaseId, origin: link.origin }, tab);
    else if (own.value?.state === "ready") void openPreview(own.value, tab);
    else prepareFor(tab);
}

function prepareFor(tab: Window): void {
    previewing = tab;

    if (own.value?.state === "preparing") return;

    const action = props.content.copy?.discard ?? actions.value?.prepare;

    if (action?.href) send(action.href);
    else closePreview();
}

function closePreview(): void {
    previewing?.close();
    previewing = null;
}

async function openPreview(copy: { id: string; origin: string }, tab: Window): Promise<void> {
    const href = actions.value?.previewHref;

    if (!href) return tab.close();

    const key = newSecret();
    const previewDigest = await digestOf(key);

    previewForm.releaseId = copy.id;
    previewForm.previewDigest = previewDigest;
    previewForm.post(href, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => tab.location.replace(`${copy.origin}/view#preview.${key}`),
        onError: () => tab.close(),
    });
}

function send(href: string): void {
    form.post(href, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => readAgain(),
        onError: () => {
            asked.value = null;
            closePreview();
        },
    });
}

function make(): void {
    const days = Number(lifetime.value);

    if (own.value?.state === "ready") {
        void issue(own.value, days);

        return;
    }

    start(props.content.copy?.discard.href ?? actions.value?.prepare.href);
}

function shareFinished(): void {
    start(choice.value?.shareFinished?.href);
}

function start(href: string | null | undefined): void {
    if (!href) return;

    asked.value = Number(lifetime.value);
    send(href);
}

function goOn(copy: ReleaseReviewData | null): void {
    if (copy === null) return;

    if (previewing && copy.state === "ready") {
        void openPreview(copy, previewing);
        previewing = null;
    } else if (copy.state === "failed") {
        closePreview();
    }

    if (asked.value === null) return;

    if (copy.state === "ready") void issue(copy, asked.value);
    else if (copy.state === "failed") asked.value = null;
}

async function issue(copy: ReleaseReviewData, days: number): Promise<void> {
    const shown = sharing.value;
    const href = actions.value?.issueHref;

    if (!shown || !href || copy.manifest === null) return;

    asked.value = null;

    const isReplacing = shown.link !== null;
    const made = await create({
        href,
        answer: "artifactLink",
        reviewed: { releaseId: copy.id },
        manifestHash: copy.manifest,
        origin: copy.origin,
        generation: shown.generation,
        lifetime: days,
        withPassword: withPassword.value,
        plays: playsNext.value,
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
        <template v-if="!sharing || !actions">
            <p class="m-0 text-field text-text-2" data-share-publish-first>
                {{ translate("artifacts.frontend.share.publish_first") }}
            </p>
        </template>
        <template v-else>
            <template v-if="sharing.link || sharing.isEndedByUpdate">
                <LinkStatus
                    :sharing="sharing"
                    :end-href="actions.endHref"
                    answer="artifactLinkEnd"
                    @changed="readAgain"
                />
            </template>
            <template v-if="sharing.link">
                <SwitchLine
                    :model-value="sharing.link.takesComments"
                    :label="translate('artifacts.frontend.review.comments')"
                    :disabled="form.processing"
                    data-link-comments
                    @update:model-value="send(actions.comments.href ?? '')"
                />
            </template>
            <template v-if="link">
                <NewLink :link="link" :password="password" />
            </template>
            <template v-else-if="sharing.link?.canBeShown">
                <ShownLink :href="actions.showHref" :generation="sharing.generation" />
            </template>
            <template v-else-if="sharing.link">
                <p class="m-0 text-small text-text-3" data-link-replace-to-see>
                    {{ translate("core.frontend.share.link.replace_to_see") }}
                </p>
            </template>
        </template>
        <SwitchCase :value="body">
            <template #noAddress>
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
            <template #off>
                <p class="m-0 text-field text-text-2" data-links-off>
                    {{ sharing?.offReason ?? translate("artifacts.frontend.review.off") }}
                </p>
            </template>
            <template #open>
                <LinkOptions v-model:lifetime="lifetime" v-model:with-password="withPassword" />
                <template v-if="content.inProgress">
                    <p class="m-0 text-field text-text-2" role="status" data-share-in-progress>
                        {{ content.inProgress.line }}
                    </p>
                </template>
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
                <GoesOut
                    :summary="content.goesOut"
                    :screens="content.screenNames"
                    :files="content.fileNames"
                    :has-code="playsNext"
                />
            </template>
        </SwitchCase>
        <template v-if="offersPlay">
            <div class="flex flex-col gap-1" data-link-play>
                <SwitchLine
                    :model-value="playing ? playing.plays : wantsPlay"
                    :label="translate('artifacts.frontend.review.plays')"
                    :disabled="form.processing || (playing !== null && !playing.isPreviewed && !playing.plays)"
                    data-link-plays
                    @update:model-value="switchPlays"
                />
                <p class="m-0 px-2 text-small text-text-3">{{ translate("artifacts.frontend.review.plays_note") }}</p>
                <SwitchCase :value="preview">
                    <template #previewed>
                        <p class="m-0 px-2 text-small text-text-2" data-link-previewed>
                            {{ translate("artifacts.frontend.review.previewed") }}
                        </p>
                    </template>
                    <template #button>
                        <SecondaryButton class="self-start" data-link-preview @click="seePlay">
                            {{ translate("artifacts.frontend.review.preview") }}
                        </SecondaryButton>
                    </template>
                    <template #browser>
                        <p class="m-0 px-2 text-small text-text-3" data-link-preview-browser>
                            {{ translate("artifacts.frontend.review.preview_browser") }}
                        </p>
                    </template>
                </SwitchCase>
            </div>
        </template>
        <template v-if="problem">
            <p class="m-0 text-field text-danger" role="alert" data-link-problem>{{ problem }}</p>
        </template>
        <template v-if="status === 'unconfirmed'">
            <p class="m-0 text-field text-tone-warn" role="status" data-link-create-unconfirmed>
                {{ translate("core.frontend.share.link.create_failed") }}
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
                        @click="send(actions?.turnOn.href ?? '')"
                    >
                        {{ translate("artifacts.frontend.review.turn_on") }}
                    </PrimaryButton>
                </template>
                <template #choose>
                    <SecondaryButton :disabled="status === 'sending'" data-share-anyway @click="make">
                        {{ translate("artifacts.frontend.share.share_anyway") }}
                    </SecondaryButton>
                    <template v-if="choice?.shareFinished">
                        <PrimaryButton :disabled="status === 'sending'" data-share-finished @click="shareFinished">
                            {{ choice.shareFinished.label }}
                        </PrimaryButton>
                    </template>
                </template>
                <template #create>
                    <PrimaryButton
                        :pending="status === 'sending'"
                        :disabled="playsNext && !own?.isPreviewed"
                        data-link-create
                        @click="make"
                    >
                        {{ makeLabel }}
                    </PrimaryButton>
                </template>
            </SwitchCase>
        </StepButtons>
    </section>
</template>
