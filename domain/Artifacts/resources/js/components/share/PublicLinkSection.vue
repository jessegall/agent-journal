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

// ----------[ State ]----------

const lifetime = ref("7");
const asked = ref<number | null>(null);
const withPassword = ref(props.content.sharing?.link?.asksPassword === true);
const form = useForm({});

// ----------[ Composables ]----------

const { opened, close, reload } = useDialog();
const { status, refusal, link, password, create, retry, forgetAfter } = useIssueLink();
const { copy: copyToClipboard } = useCopy();

// ----------[ Computed ]----------

const sharing = computed(() => props.content.sharing);
const actions = computed(() => props.content.actions);

const own = computed(() => {
    const copy = props.content.copy;

    return copy && copy.isMine && copy.version === actions.value?.version && copy.origin === sharing.value?.address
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
    if (sharing.value?.isOff) return sharing.value.canTurnOn ? "turnOn" : "none";

    return sharing.value && !isPreparing.value ? "create" : "none";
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

    const action = props.content.copy?.discard ?? actions.value?.prepare;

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
                <GoesOut :summary="content.goesOut" :screens="content.screenNames" :files="content.fileNames" />
            </template>
        </SwitchCase>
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
                <template #create>
                    <PrimaryButton :pending="status === 'sending'" data-link-create @click="make">
                        {{ makeLabel }}
                    </PrimaryButton>
                </template>
            </SwitchCase>
        </StepButtons>
    </section>
</template>
