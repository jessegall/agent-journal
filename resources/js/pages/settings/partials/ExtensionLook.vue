<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { newBrowserKey } from "@shared/browserKey";
import { showToast } from "@shared/toasts";
import { provideActionScope } from "@shared/usePageActions";
import ExtensionFrame from "./ExtensionFrame.vue";
import ExtensionPictures from "./ExtensionPictures.vue";
import ExtensionRun from "./ExtensionRun.vue";
import type { ExtensionFetchData, ExtensionInstallData, ExtensionLookData } from "@/generated/types/core";

/**
 * A version of an extension before the yes: what it does, what it changes and the way to install it, or why it does
 * not fit.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    look: ExtensionLookData;
    extensionInstall: ExtensionInstallData;
    extensionFetch: ExtensionFetchData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({ link: "", asked: "" });

// ----------[ Computed ]----------

const isChecking = computed(
    () => form.processing || (isAnswer(props.extensionFetch) && props.extensionFetch?.state === "looking"),
);

// ----------[ Watchers ]----------

watch(
    () => props.extensionInstall.installedHref,
    (href) => href && router.visit(href),
);

watch(
    () => props.extensionInstall.stoppedNotice,
    (notice) => notice && leaveStopped(notice),
);

watch(() => props.extensionFetch, showAnswer);

// ----------[ Lifecycle ]----------

provideActionScope(() => props.extensionInstall.forms);
onMounted(openSetup);

// ----------[ Methods ]----------

/** The switch-over reloads this page whole, so a setup that waits opens without a change to watch. */
function openSetup(): void {
    const { opensSetup, installedHref } = props.extensionInstall;

    if (opensSetup && installedHref) router.visit(installedHref);
}

function leaveStopped(notice: string): void {
    showToast(notice, "info");
    router.visit(props.look.frame.backHref);
}

function checkAgain(): void {
    form.link = props.look.link;
    form.asked = newBrowserKey();
    form.post(props.look.fetchUrl, { preserveScroll: true, preserveState: true });
}

function isAnswer(fetch: ExtensionFetchData | null): boolean {
    return form.asked !== "" && fetch?.asked === form.asked;
}

/** A look that found it opens it; one that needs an account or found nothing goes on in the list. */
function showAnswer(fetch: ExtensionFetchData | null): void {
    if (!isAnswer(fetch) || fetch?.state === "looking") return;

    router.visit(fetch?.href ?? props.look.frame.backHref);
}
</script>

<template>
    <ExtensionFrame :frame="look.frame" data-extension-look>
        <template v-if="extensionInstall.run">
            <ExtensionRun :run="extensionInstall.run" :copy-label="look.copyLabel" />
        </template>
        <template v-else-if="look.refusals.length">
            <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ look.missingTitle }}</h3>
            <ul class="m-0 list-none border-t border-line p-0" data-extension-refusals>
                <template v-for="reason in look.refusals" :key="reason">
                    <li class="flex items-center gap-2 border-b border-line py-3 text-body text-text">
                        <Icon name="close" :size="14" class="-ml-5 flex-none text-danger" />
                        {{ reason }}
                    </li>
                </template>
            </ul>
            <div class="mt-7 flex flex-wrap items-center gap-4">
                <SecondaryButton size="large" :pending="isChecking" @click="checkAgain">
                    {{ look.checkAgainLabel }}
                </SecondaryButton>
                <p class="m-0 text-body text-text-2">{{ look.nothingInstalled }}</p>
            </div>
        </template>
        <template v-else>
            <template v-if="look.pictures.length > 1">
                <ExtensionPictures class="mb-8" :look="look" />
            </template>
            <div
                class="grid gap-x-8 gap-y-6"
                :class="
                    look.pictures.length === 1
                        ? '@4xl/page:grid-cols-[minmax(0,1fr)_minmax(0,18rem)]'
                        : '@2xl/page:grid-cols-2'
                "
            >
                <template v-if="look.pictures.length === 1">
                    <ExtensionPictures :look="look" />
                </template>
                <div :class="look.pictures.length === 1 ? 'grid content-start gap-6' : 'contents'">
                    <template v-if="look.does.length">
                        <div data-extension-does>
                            <h3 class="m-0 mb-3 text-body font-semibold text-text">{{ look.doesTitle }}</h3>
                            <ul class="m-0 flex list-disc flex-col gap-1 pl-5 text-body text-text">
                                <template v-for="line in look.does" :key="line">
                                    <li>{{ line }}</li>
                                </template>
                            </ul>
                        </div>
                    </template>
                    <template v-if="look.changes.length">
                        <div data-extension-changes>
                            <h3 class="m-0 mb-3 text-body font-semibold text-text">{{ look.changesTitle }}</h3>
                            <ul class="m-0 flex list-none flex-col gap-1 p-0 text-body text-text">
                                <template v-for="change in look.changes" :key="change">
                                    <li class="flex items-center gap-2">
                                        <Icon name="plus" :size="12" class="flex-none text-text-3" />
                                        {{ change }}
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>
            </div>
            <div
                class="sticky bottom-0 -mr-settings -ml-10 mt-7 flex flex-col-reverse gap-3 border-t border-line bg-bg px-settings py-3 @2xl/page:static @2xl/page:m-0 @2xl/page:mt-7 @2xl/page:flex-row @2xl/page:items-center @2xl/page:gap-4 @2xl/page:border-0 @2xl/page:p-0"
                data-extension-action
            >
                <template v-if="extensionInstall.install">
                    <PageActionButton :action="extensionInstall.install" size="large" is-primary />
                </template>
                <template v-if="extensionInstall.installedHref">
                    <PrimaryButton size="large" :href="extensionInstall.installedHref">
                        {{ look.openLabel }}
                    </PrimaryButton>
                </template>
                <template v-if="extensionInstall.notYet">
                    <p class="m-0 text-field text-text-2">{{ extensionInstall.notYet }}</p>
                </template>
                <template v-if="extensionInstall.install">
                    <p class="m-0 flex items-center gap-2 text-body text-text-2">
                        <Icon name="warning" :size="14" class="flex-none text-tone-warn" />
                        {{ look.warning }}
                    </p>
                </template>
            </div>
        </template>
    </ExtensionFrame>
</template>
