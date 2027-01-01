<script setup lang="ts">
import { router, useHttp } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import LinkOptions from "@components/share/LinkOptions.vue";
import LinkStatus from "@components/share/LinkStatus.vue";
import NewLink from "@components/share/NewLink.vue";
import ShownLink from "@components/share/ShownLink.vue";
import ShareTunnel from "@components/share/ShareTunnel.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { SharedPageSectionData, SharedPreviewData } from "@generated/types/core";
import { useRoomyStep } from "@shared/roomyStep";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import { useIssueLink } from "@shared/useIssueLink";

/**
 * The public link of a record with a page of its own: the page a reader would get, and the link that shows it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: SharedPageSectionData;
}>();

// ----------[ State ]----------

const preview = ref<SharedPreviewData | null>(null);
const problem = ref("");
const lifetime = ref("7");
const withPassword = ref(props.content.link?.asksPassword === true);
const isUpdating = ref(false);
const isUpdateLost = ref(false);
const isReplacing = ref(false);
let operationId = "";

// ----------[ Composables ]----------

const request = useHttp<{ type: string; id: string }, SharedPreviewData>({
    type: props.content.type,
    id: props.content.id,
});

const { close, reload } = useDialog();
const { status, refusal, link, password, create, retry, forgetAfter } = useIssueLink();

// ----------[ Computed ]----------

const isReady = computed(
    () => !props.content.isOff && !props.content.awaitsPublishing && props.content.address.address !== null,
);

const stage = computed(() => {
    if (props.content.isOff) return "off";
    if (props.content.awaitsPublishing) return "draft";

    return props.content.address.address ? "open" : "unaddressed";
});

const isChoosing = computed(() => isReplacing.value && preview.value !== null && props.content.link !== null);
const asksOptions = computed(() => isReady.value && (!props.content.link || isChoosing.value));
const isPreviewShown = computed(() => preview.value !== null);
const reference = computed(() => ({ type: props.content.type, id: props.content.id }));
const shownLink = computed(() => ({ link: props.content.link, generation: props.content.generation }));

const whole = computed(() => {
    if (link.value) return "new";
    if (props.content.link?.canBeShown) return "shown";

    return props.content.link ? "replaceToSee" : "none";
});

const button = computed(() => {
    if (isChoosing.value) return "replacing";
    if (isReady.value) return preview.value ? "refresh" : "preview";

    const canSetUp = !props.content.isOff && !props.content.awaitsPublishing && props.content.address.setUpHref;

    return canSetUp ? "setUp" : "none";
});

// ----------[ Watchers ]----------

watch(
    () => props.content.generation,
    (generation) => {
        forgetAfter(generation);
        isReplacing.value = false;
        withPassword.value = props.content.link?.asksPassword === true;
    },
);

// ----------[ Lifecycle ]----------

useRoomyStep(isPreviewShown);
onBeforeUnmount(() => request.cancel());

// ----------[ Methods ]----------

async function show(): Promise<void> {
    problem.value = "";
    isUpdateLost.value = false;

    const shown = await request
        .post(props.content.previewHref, {
            onError: (errors) => (problem.value = Object.values(errors).join(" ")),
        })
        .catch(() => {
            problem.value = translate("core.frontend.share.page.failed");

            return null;
        });

    preview.value = shown ?? null;
}

function forgetPreview(): void {
    preview.value = null;
    isReplacing.value = false;
}

function readAgain(): void {
    reload({ only: ["section"] });
}

async function make(): Promise<void> {
    const reviewed = preview.value;

    if (!reviewed) return;

    const made = await create({
        href: props.content.issueHref,
        answer: "sharedLink",
        reviewed: { ...reference.value, copyId: reviewed.copyId },
        manifestHash: reviewed.manifest,
        origin: reviewed.origin,
        generation: props.content.generation,
        lifetime: Number(lifetime.value),
        withPassword: withPassword.value,
    });

    if (made !== null) forgetPreview();

    readAgain();
}

async function makeAgain(): Promise<void> {
    if ((await retry()) !== null) forgetPreview();

    readAgain();
}

function update(): void {
    operationId = crypto.randomUUID();
    sendUpdate();
}

function sendUpdate(): void {
    const reviewed = preview.value;

    if (!reviewed) return;

    const lost = (): false => {
        isUpdateLost.value = true;

        return false;
    };

    isUpdating.value = true;
    isUpdateLost.value = false;
    problem.value = "";

    router.post(
        props.content.updateHref,
        {
            ...reference.value,
            copyId: reviewed.copyId,
            manifestHash: reviewed.manifest,
            generation: props.content.generation,
            operationId,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                forgetPreview();
                readAgain();
            },
            onError: (errors) => {
                problem.value = Object.values(errors).join(" ");
                readAgain();
            },
            onHttpException: lost,
            onNetworkError: lost,
            onFinish: () => (isUpdating.value = false),
        },
    );
}

function setUp(): void {
    if (!props.content.address.setUpHref) return;

    close();
    router.visit(props.content.address.setUpHref);
}
</script>

<template>
    <section
        class="flex flex-col gap-3 px-4 pt-3 pb-4"
        :class="{ 'min-[760px]:min-h-0 min-[760px]:flex-1': preview }"
        data-public-page
    >
        <template v-if="content.link">
            <LinkStatus
                :sharing="shownLink"
                :end-href="content.endHref"
                answer="sharedLinkEnd"
                :end-body="reference"
                @changed="readAgain"
            />
            <template v-if="content.link.isBehind">
                <p class="m-0 text-small text-tone-warn" data-link-behind>
                    {{ translate("core.frontend.share.link.behind") }}
                </p>
            </template>
        </template>
        <SwitchCase :value="whole">
            <template #new>
                <template v-if="link">
                    <NewLink :link="link" :password="password" />
                </template>
            </template>
            <template #shown>
                <ShownLink :href="content.showHref" :record="reference" :generation="content.generation" />
            </template>
            <template #replaceToSee>
                <p class="m-0 text-small text-text-3" data-link-replace-to-see>
                    {{ translate("core.frontend.share.link.replace_to_see") }}
                </p>
            </template>
        </SwitchCase>
        <SwitchCase :value="stage">
            <template #off>
                <p class="m-0 text-field text-text-2" data-public-links-off>
                    {{ translate("core.frontend.share.page.off") }}
                </p>
            </template>
            <template #draft>
                <p class="m-0 text-field text-text-2" data-share-publish-first>
                    {{ translate("core.frontend.share.page.publish_first") }}
                </p>
            </template>
            <template #unaddressed>
                <p class="m-0 text-field text-text-2" data-no-public-address>
                    {{ content.address.restriction ?? translate("core.frontend.share.page.no_address") }}
                </p>
                <template v-for="tunnel in content.address.tunnels" :key="tunnel.key">
                    <ShareTunnel :tunnel="tunnel" />
                </template>
            </template>
            <template #open>
                <template v-if="!content.link">
                    <p class="m-0 wrap-anywhere text-field text-text-2" data-share-address>
                        {{ content.address.address }}
                    </p>
                </template>
                <p class="m-0 text-small text-text-3" data-share-address-note>{{ content.addressNote }}</p>
                <p class="m-0 text-small text-text-3">{{ translate("core.frontend.share.page.visible") }}</p>
            </template>
        </SwitchCase>
        <template v-if="problem">
            <p class="m-0 text-field text-danger" role="alert" data-preview-problem>{{ problem }}</p>
        </template>
        <template v-if="asksOptions">
            <LinkOptions v-model:lifetime="lifetime" v-model:with-password="withPassword" />
        </template>
        <template v-if="status === 'unconfirmed'">
            <p class="m-0 text-field text-tone-warn" role="status" data-link-create-unconfirmed>
                {{ translate("core.frontend.share.link.create_failed") }}
            </p>
            <SecondaryButton class="self-start" data-link-retry @click="makeAgain">
                {{ translate("core.frontend.share.link.retry") }}
            </SecondaryButton>
        </template>
        <template v-if="status === 'refused'">
            <p class="m-0 text-field text-danger" role="alert" data-link-refused>{{ refusal }}</p>
        </template>
        <template v-if="isUpdateLost">
            <p class="m-0 text-field text-tone-warn" role="status" data-link-update-unconfirmed>
                {{ translate("core.frontend.share.link.update_failed") }}
            </p>
            <SecondaryButton class="self-start" data-link-update-retry @click="sendUpdate">
                {{ translate("core.frontend.share.link.retry") }}
            </SecondaryButton>
        </template>
        <template v-if="preview">
            <template v-for="line in preview.omissions" :key="line">
                <p class="m-0 text-small text-tone-warn" data-preview-omission>{{ line }}</p>
            </template>
            <div class="flex flex-col gap-3 min-[760px]:min-h-0 min-[760px]:flex-1 min-[760px]:flex-row">
                <iframe
                    class="h-[60vh] w-full rounded-card border border-line bg-bg min-[760px]:h-full min-[760px]:flex-3"
                    sandbox=""
                    referrerpolicy="no-referrer"
                    :srcdoc="preview.html"
                    :title="translate('core.frontend.share.page.frame')"
                    data-preview-frame
                />
                <div class="flex h-[60vh] min-h-0 flex-col gap-1 min-[760px]:h-full min-[760px]:flex-2">
                    <p class="m-0 text-small text-text-3">{{ translate("core.frontend.share.page.text") }}</p>
                    <p
                        class="m-0 min-h-0 flex-1 overflow-y-auto rounded-card border border-line p-3 text-small whitespace-pre-wrap wrap-anywhere text-text-2"
                        tabindex="0"
                        v-text="preview.text"
                        data-preview-text
                    />
                </div>
            </div>
        </template>
        <StepButtons>
            <SwitchCase :value="button">
                <template #refresh>
                    <GhostButton :pending="request.processing" data-preview-refresh @click="show">
                        {{ translate("core.frontend.share.page.refresh") }}
                    </GhostButton>
                    <template v-if="content.link">
                        <SecondaryButton data-link-replace @click="isReplacing = true">
                            {{ translate("core.frontend.share.link.replace") }}
                        </SecondaryButton>
                        <PrimaryButton :pending="isUpdating" data-link-update @click="update">
                            {{ translate("core.frontend.share.link.update") }}
                        </PrimaryButton>
                    </template>
                    <template v-else>
                        <PrimaryButton :pending="status === 'sending'" data-link-create @click="make">
                            {{ translate("core.frontend.share.link.create") }}
                        </PrimaryButton>
                    </template>
                </template>
                <template #replacing>
                    <GhostButton data-link-replace-cancel @click="isReplacing = false">
                        {{ translate("core.frontend.words.cancel") }}
                    </GhostButton>
                    <PrimaryButton :pending="status === 'sending'" data-link-replace-confirm @click="make">
                        {{ translate("core.frontend.share.link.replace") }}
                    </PrimaryButton>
                </template>
                <template #preview>
                    <PrimaryButton :pending="request.processing" data-preview @click="show">
                        {{ translate("core.frontend.share.page.preview") }}
                    </PrimaryButton>
                </template>
                <template #setUp>
                    <PrimaryButton data-set-up-tunnel @click="setUp">
                        {{ translate("core.frontend.share.page.set_up") }}
                    </PrimaryButton>
                </template>
            </SwitchCase>
        </StepButtons>
    </section>
</template>
