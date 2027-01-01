<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import FieldWithButton from "@components/form/FieldWithButton.vue";
import Input from "@components/form/Input.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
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

function changeLink(): void {
    form.clearErrors("link");
    endLook();
}

function stopLook(): void {
    if (endLook()) form.link = "";
}

function endLook(): boolean {
    const asked = form.processing ? form.asked : fetched.value?.asked;

    if (!isLooking.value || !asked) return false;

    const hasAnswer = props.extensionFetch?.asked === asked && props.extensionFetch.state !== "looking";

    if (hasAnswer) return false;

    const body = new FormData();
    body.set("asked", asked);
    navigator.sendBeacon(props.extensionField.stopUrl, body);
    stopped.value = asked;
    awaited.value = "";
    form.cancel();

    return true;
}
</script>

<template>
    <div data-extension-list>
        <SettingsContent>
            <FieldWithButton icon="link" :is-invalid="Boolean(form.errors.link)" @submit="look()">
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
                <template #end>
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
                </template>
            </FieldWithButton>
            <SwitchCase :value="below">
                <template #error>
                    <p class="mt-2 mb-0 text-small text-danger" role="alert">{{ form.errors.link }}</p>
                </template>
                <template #looking>
                    <p class="mt-2 mb-0 text-small text-text-3" aria-live="polite">{{ fetched?.title }}</p>
                </template>
                <template #accounts />
                <template #default>
                    <p class="mt-2 mb-0 text-small text-text-3">
                        {{ extensionField.likeLabel }}
                        <span class="font-mono text-badge text-text-2">{{ extensionField.example }}</span>
                    </p>
                </template>
            </SwitchCase>
        </SettingsContent>
        <template v-if="below === 'accounts' && fetched">
            <ExtensionAccounts :fetch="fetched" @choose="lookWith" />
        </template>
        <template v-if="installed.length">
            <SettingsSection :title="extensions.installedTitle" :count="installed.length">
                <template v-for="row in installed" :key="row.name">
                    <ExtensionRow :row="row" :extension-fetch="extensionFetch" />
                </template>
            </SettingsSection>
        </template>
        <template v-else-if="!fetched">
            <SettingsEmpty :title="extensions.emptyText" />
        </template>
        <template v-if="extensions.kept.length">
            <SettingsSection :title="extensions.keptTitle">
                <template v-for="row in extensions.kept" :key="row.name">
                    <ExtensionRow :row="row" :extension-fetch="extensionFetch" />
                </template>
            </SettingsSection>
        </template>
    </div>
</template>
