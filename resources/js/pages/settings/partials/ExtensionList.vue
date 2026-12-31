<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import ExtensionAccounts from "./ExtensionAccounts.vue";
import ExtensionRow from "./ExtensionRow.vue";
import { useAwaitedLook } from "./useAwaitedLook";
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

const stopped = ref("");

const form = useForm<{
    link: string;
    asked: string;
    account?: string;
}>({
    link: "",
    asked: "",
});

// ----------[ Composables ]----------

const { awaited, ask } = useAwaitedLook(() => props.extensionFetch);

// ----------[ Computed ]----------

/** How the look stands, without one this page ended that the journal still shows as looking. */
const fetched = computed(() => {
    const fetch = props.extensionFetch;

    return fetch?.state === "looking" && fetch.asked === stopped.value ? null : fetch;
});
const isLooking = computed(() => form.processing || fetched.value?.state === "looking");
const below = computed(() => {
    if (form.errors.link) return "error";

    const state = fetched.value?.state ?? "example";

    return state === "choose" || state === "missing" ? "accounts" : state;
});

const installed = computed(() => props.extensions.installed);

// ----------[ Watchers ]----------

watch(() => props.extensionFetch?.looksAgain, lookAgain);

// ----------[ Lifecycle ]----------

onMounted(lookAgain);

// Leaving the page or closing the tab ends a look that still runs.
onMounted(() => window.addEventListener("pagehide", stopLook));
onBeforeUnmount(() => {
    window.removeEventListener("pagehide", stopLook);
    stopLook();
});

// ----------[ Methods ]----------

function lookAgain(): void {
    const fetch = props.extensionFetch;

    if (fetch?.looksAgain && fetch.link) look(fetch.link);
}

function lookWith(account: SetupOptionData): void {
    if (props.extensionFetch?.link) look(props.extensionFetch.link, account.choice);
}

function look(link: string = form.link, account?: string): void {
    if (!link.trim()) return;

    form.link = link;
    form.account = account;
    form.asked = ask();
    form.post(props.extensionField.fetchUrl, { preserveScroll: true, preserveState: true });
}

/** Another link in the field ends the look at the one before it. A look starts only with the button or Enter. */
function changeLink(): void {
    form.clearErrors("link");
    endLook();
}

function stopLook(): void {
    if (endLook()) form.link = "";
}

/** A beacon still leaves while the tab closes, and needs no answer. False when no look runs. */
function endLook(): boolean {
    const asked = form.processing ? form.asked : fetched.value?.asked;

    if (!isLooking.value || !asked) return false;

    const hasAnswer = props.extensionFetch?.asked === asked && props.extensionFetch.state !== "looking";

    if (hasAnswer) return false;

    navigator.sendBeacon(props.extensionField.stopUrl, new URLSearchParams({ asked }));
    stopped.value = asked;
    awaited.value = "";
    form.cancel();

    return true;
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
                @input="changeLink"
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
        <SwitchCase :value="below">
            <template #error>
                <p class="pt-2 pl-3.5 text-small text-danger" role="alert">{{ form.errors.link }}</p>
            </template>
            <template #looking>
                <p class="pt-2 pl-3.5 text-small text-text-3" aria-live="polite">{{ fetched?.title }}</p>
            </template>
            <template #accounts>
                <ExtensionAccounts v-if="fetched" class="mt-3" :fetch="fetched" @choose="lookWith" />
            </template>
            <template #default>
                <p class="pt-2 pl-3.5 text-small text-text-3">
                    {{ extensionField.likeLabel }}
                    <span class="font-mono text-badge text-text-2">{{ extensionField.example }}</span>
                </p>
            </template>
        </SwitchCase>

        <template v-if="installed.length">
            <h3 class="mt-8 mb-2 text-body font-semibold text-text">
                {{ extensions.installedTitle }}
                <span class="ml-1.5 font-normal text-text-3 tabular-nums">{{ installed.length }}</span>
            </h3>
            <div class="border-t border-line">
                <template v-for="row in installed" :key="row.name">
                    <ExtensionRow :row="row" :extension-fetch="extensionFetch" />
                </template>
            </div>
        </template>
        <template v-else-if="!fetched">
            <EmptyState icon="plug" :title="extensions.emptyText" />
        </template>

        <template v-if="extensions.kept.length">
            <h3 class="mt-8 mb-2 text-body font-semibold text-text">{{ extensions.keptTitle }}</h3>
            <div class="border-t border-line">
                <template v-for="row in extensions.kept" :key="row.name">
                    <ExtensionRow :row="row" :extension-fetch="extensionFetch" />
                </template>
            </div>
        </template>
    </div>
</template>
