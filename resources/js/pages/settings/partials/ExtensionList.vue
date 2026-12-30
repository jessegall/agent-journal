<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { newBrowserKey } from "@shared/browserKey";
import CloseButton from "@components/button/CloseButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import SetupOptions from "@components/layout/SetupOptions.vue";
import ExtensionRow from "./ExtensionRow.vue";
import type {
    ExtensionFetchData,
    ExtensionFieldData,
    ExtensionListData,
    SetupOptionData,
} from "@/generated/types/core";

/**
 * The list of extensions: the field a link is pasted in with how the look at it stands, what is installed and what data
 * is kept.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    extensions: ExtensionListData;
    extensionFetch: ExtensionFetchData | null;
    extensionField: ExtensionFieldData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm<{ link: string; asked: string; account?: string }>({ link: "", asked: "" });
const awaited = ref("");
const stopped = ref("");

// ----------[ Computed ]----------

const installed = computed(() => props.extensions.installed);
/** How the look stands, without one this page ended that the journal still shows as looking. */
const fetched = computed(() => {
    const fetch = props.extensionFetch;

    return fetch?.state === "looking" && fetch.asked === stopped.value ? null : fetch;
});
const isLooking = computed(() => form.processing || fetched.value?.state === "looking");

// ----------[ Watchers ]----------

watch(
    () => props.extensionFetch,
    () => openFound(),
);

// ----------[ Lifecycle ]----------

// Coming back from connecting an account, the look goes on by itself.
onMounted(lookAgain);
watch(() => props.extensionFetch?.looksAgain, lookAgain);

// Leaving the page or closing the tab ends a look that still runs.
onMounted(() => window.addEventListener("pagehide", stopLook));
onBeforeUnmount(() => {
    window.removeEventListener("pagehide", stopLook);
    stopLook();
});

// ----------[ Methods ]----------

function lookAgain(): void {
    if (props.extensionFetch?.looksAgain) look(props.extensionFetch.link);
}

function lookWith(account: SetupOptionData): void {
    if (props.extensionFetch) look(props.extensionFetch.link, account.choice);
}

function look(link: string = form.link, account?: string): void {
    if (!link.trim()) return;

    form.link = link;
    form.account = account;
    form.asked = newBrowserKey();
    awaited.value = form.asked;
    form.post(props.extensionField.fetchUrl, { preserveScroll: true, preserveState: true });
}

/** A beacon still leaves while the tab closes, and needs no answer. */
function stopLook(): void {
    const asked = form.processing ? form.asked : fetched.value?.asked;

    if (!isLooking.value || !asked) return;

    const hasAnswer = props.extensionFetch?.asked === asked && props.extensionFetch.state !== "looking";

    if (hasAnswer) return;

    navigator.sendBeacon(props.extensionField.stopUrl, new URLSearchParams({ asked }));
    stopped.value = asked;
    awaited.value = "";
    form.cancel();
    form.link = "";
}

function lookAtPaste(event: ClipboardEvent): void {
    const pasted = event.clipboardData?.getData("text").trim();

    if (!pasted) return;

    event.preventDefault();
    look(pasted);
}

function openFound(): void {
    const fetch = props.extensionFetch;

    if (fetch?.state !== "found" || !fetch.href || fetch.asked !== awaited.value) return;

    awaited.value = "";
    router.visit(fetch.href);
}
</script>

<template>
    <div class="max-w-225 px-settings pt-6 pb-8" data-extension-list>
        <form
            class="flex h-14 items-center gap-2.5 rounded-card border bg-bg-2 pr-1.5 pl-3.5 text-text-3 @2xl/page:h-12"
            :class="form.errors.link ? 'border-danger' : 'border-border-3 focus-within:border-text-3'"
            @submit.prevent="look()"
        >
            <Icon name="link" :size="16" />
            <Input
                v-model="form.link"
                bare
                class="flex-1 text-empty"
                :placeholder="extensionField.placeholder"
                :aria-label="extensionField.fieldLabel"
                spellcheck="false"
                autocomplete="off"
                @paste="lookAtPaste"
                @keydown.esc="stopLook"
            />
            <template v-if="isLooking">
                <Spinner size="md" />
                <CloseButton :label="extensionField.stopLabel" size="xs" class="mr-2" @click="stopLook" />
            </template>
            <template v-else-if="fetched?.state === 'missing'">
                <SecondaryButton type="submit" size="large">{{ extensionField.againLabel }}</SecondaryButton>
            </template>
            <template v-else>
                <PrimaryButton type="submit" size="large" :disabled="!form.link">
                    {{ extensionField.reviewLabel }}
                </PrimaryButton>
            </template>
        </form>
        <template v-if="form.errors.link">
            <p class="pt-2 pl-3.5 text-small text-danger" role="alert">{{ form.errors.link }}</p>
        </template>
        <template v-else-if="fetched?.state === 'looking'">
            <p class="pt-2 pl-3.5 text-small text-text-3" aria-live="polite">{{ fetched.title }}</p>
        </template>
        <template v-else-if="fetched?.state === 'choose'">
            <section class="flex flex-col gap-3 pt-6" aria-live="polite" data-extension-choose>
                <h3 class="m-0 text-body font-semibold text-text">{{ fetched.title }}</h3>
                <SetupOptions :options="fetched.choices" :label="fetched.title" @choose="lookWith" />
            </section>
        </template>
        <template v-else-if="fetched?.state === 'missing'">
            <section class="flex flex-col gap-3 pt-6" aria-live="polite" data-extension-missing>
                <div>
                    <h3 class="m-0 text-body font-semibold text-text">{{ fetched.title }}</h3>
                    <p class="m-0 text-field text-text-3">{{ fetched.text }}</p>
                </div>
                <div class="border-t border-line empty:hidden">
                    <template v-for="account in fetched.accounts" :key="account.name">
                        <div class="flex min-h-12 items-center gap-3 border-b border-line">
                            <Icon name="close" :size="14" class="text-danger" />
                            <span class="min-w-0 flex-1">
                                <b class="block text-body font-medium text-text">{{ account.name }}</b>
                                <span class="block text-field text-text-3">{{ account.line }}</span>
                            </span>
                        </div>
                    </template>
                </div>
                <template v-if="fetched.connectHref">
                    <div>
                        <PrimaryButton :href="fetched.connectHref" size="large">
                            {{ fetched.connectLabel }}
                        </PrimaryButton>
                    </div>
                </template>
                <p class="m-0 text-field text-text-3">{{ fetched.againText }}</p>
            </section>
        </template>
        <template v-else>
            <p class="flex flex-wrap items-center gap-x-1 pt-2 pl-3.5 text-small text-text-3">
                <span>{{ extensionField.likeLabel }}</span>
                <template v-for="(example, position) in extensionField.examples" :key="example">
                    <button
                        type="button"
                        class="rounded-badge px-1.25 font-mono text-badge text-text-2 hover:bg-hover hover:text-text"
                        :class="{ 'max-sm:hidden': position > 0 }"
                        @click="look(example)"
                    >
                        {{ example }}
                    </button>
                </template>
            </p>
        </template>

        <h3 class="mt-8 mb-2 text-body font-semibold text-text">
            {{ extensions.installedTitle }}
            <template v-if="installed.length">
                <span class="ml-1.5 font-normal text-text-3 tabular-nums">{{ installed.length }}</span>
            </template>
        </h3>
        <div class="border-t border-line">
            <template v-for="row in installed" :key="row.href">
                <ExtensionRow :row="row" />
            </template>
            <template v-if="!installed.length">
                <p class="m-0 flex min-h-15 items-center border-b border-line text-field text-text-3">
                    {{ extensions.emptyText }}
                </p>
            </template>
        </div>

        <template v-if="extensions.kept.length">
            <h3 class="mt-8 mb-2 text-body font-semibold text-text">{{ extensions.keptTitle }}</h3>
            <div class="border-t border-line">
                <template v-for="row in extensions.kept" :key="row.href">
                    <ExtensionRow :row="row" />
                </template>
            </div>
        </template>
    </div>
</template>
