<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import { newBrowserKey } from "@shared/browserKey";
import { showToast } from "@shared/toasts";
import { provideActionScope } from "@shared/usePageActions";
import ExtensionConsent from "./ExtensionConsent.vue";
import ExtensionFrame from "./ExtensionFrame.vue";
import ExtensionPresentation from "./ExtensionPresentation.vue";
import ExtensionRefusals from "./ExtensionRefusals.vue";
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

const form = useForm({
    link: "",
    asked: "",
});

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
            <ExtensionRefusals :look="look" :is-checking="isChecking" @check="checkAgain" />
        </template>
        <template v-else>
            <ExtensionPresentation :look="look" />
            <ExtensionConsent :look="look" :extension-install="extensionInstall" />
        </template>
    </ExtensionFrame>
</template>
