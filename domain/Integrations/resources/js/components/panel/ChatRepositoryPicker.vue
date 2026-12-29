<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import SearchField from "@components/form/SearchField.vue";
import { useAskOnceListening } from "@shared/liveListening";
import { usePanelListPlace } from "@shared/panelListPlace";
import { translate } from "@shared/translate";
import type {
    ChatRepositoryPickerData,
    RepositoryGroupData,
    RepositoryOptionData,
} from "@generated/types/integrations";
import RepositoryOption from "./RepositoryOption.vue";

/**
 * The repositories to put on the list of a chat: those of projects, then what the accounts of the viewer read by owner. A
 * tick saves at once. An address that is not among them is looked up.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    picker?: ChatRepositoryPickerData;
    count: number;
    manageHref: string;
}>();

defineEmits<{
    close: [];
}>();

const SEARCH = translate("integrations.frontend.chat_panel.search");
const ADDRESS = /^(https?:\/\/|git@|ssh:\/\/)|^[\w.-]+\/[\w.-]+$|^[\w-]+\.[\w.:-]+\/\S+$/;
const GITHUB = /^(https?:\/\/|git@|ssh:\/\/git@)?github\.com[/:]/;

// ----------[ State ]----------

const words = ref("");
const isLooking = ref(false);
const lookedUp = ref("");

// ----------[ Composables ]----------

const place = usePanelListPlace();
useAskOnceListening(
    () => props.picker?.isPending === true,
    () => read(lookedUp.value),
);

// ----------[ Computed ]----------

const query = computed(() => nameIn(words.value));

const groups = computed(() =>
    (props.picker?.groups ?? [])
        .map((group) => ({ ...group, options: group.options.filter((option) => matches(option)) }))
        .filter((group) => group.options.length > 0),
);

const isWaiting = computed(() => props.picker === undefined || props.picker.isPending);

const isEmpty = computed(() => !isWaiting.value && !isLooking.value && groups.value.length === 0);

// ----------[ Watchers ]----------

// A read that ended brings the whole list back, so a pasted address is asked about again.
watch(
    () => props.picker,
    (picker) => {
        if (picker && !isLooking.value && picker.address !== lookedUp.value) read(lookedUp.value);
    },
);

// ----------[ Lifecycle ]----------

onMounted(() => read(""));

// ----------[ Methods ]----------

function nameIn(text: string): string {
    return text
        .trim()
        .toLowerCase()
        .replace(GITHUB, "")
        .replace(/\.git$|\/$/, "");
}

function matches(option: RepositoryOptionData): boolean {
    if (query.value === "") return true;

    return !option.isWholeOwner && option.repository.toLowerCase().includes(query.value);
}

function read(address: string): void {
    isLooking.value = true;
    lookedUp.value = address;

    router.reload({
        only: [place.valueName("picker")],
        data: { address },
        preserveErrors: true,
        preserveUrl: true,
        onFinish: () => (isLooking.value = false),
    });
}

function search(): void {
    const address = words.value.trim();

    if (!ADDRESS.test(address)) {
        if (lookedUp.value !== "") read("");

        return;
    }

    const isRead = lookedUp.value === "" ? groups.value.length > 0 : nameIn(lookedUp.value) === query.value;

    if (!isRead) read(address);
}

function flip(group: RepositoryGroupData, option: RepositoryOptionData): void {
    if (option.isListed && option.removeHref === null) return;

    const href = option.isListed && option.removeHref ? option.removeHref : group.addHref;
    const values = option.isListed ? {} : { repository: option.repository, isWholeOwner: option.isWholeOwner };

    router.post(href, values, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => read(lookedUp.value),
    });
}
</script>

<template>
    <div class="flex min-h-full flex-col" data-repository-picker>
        <header class="sticky top-0 z-10 flex flex-col gap-2 border-b border-line bg-bg px-4 py-2.5">
            <div class="flex items-center gap-1">
                <IconButton
                    icon="back"
                    size="sm"
                    class="-ml-1.5"
                    :label="translate('integrations.frontend.chat_panel.back')"
                    data-close-picker
                    @click="$emit('close')"
                />
                <h3 class="m-0 text-field font-medium text-text">
                    {{ translate("integrations.frontend.chat_panel.add_repository") }}
                </h3>
            </div>
            <SearchField
                v-model="words"
                inset
                class="w-full"
                :label="SEARCH"
                :placeholder="SEARCH"
                :search-delay="400"
                @search="search"
            />
        </header>
        <div class="flex flex-1 flex-col gap-4 px-4 py-3">
            <template v-for="group in groups" :key="group.key">
                <section :aria-label="group.name" :data-repository-group="group.key">
                    <template v-if="group.name !== ''">
                        <h4 class="m-0 flex min-h-7 items-center text-small font-normal text-text-3">
                            {{ group.name }}
                        </h4>
                    </template>
                    <ul class="m-0 list-none p-0">
                        <template v-for="option in group.options" :key="`${group.key} ${option.repository}`">
                            <RepositoryOption :option="option" @flip="flip(group, option)" />
                        </template>
                    </ul>
                </section>
            </template>
            <template v-if="(isWaiting || isLooking) && groups.length === 0">
                <SkeletonLines :label="translate('integrations.frontend.chat_panel.loading')" :count="4" />
            </template>
            <template v-if="picker?.failure">
                <div class="flex items-center gap-3 rounded-card border border-border px-3 py-2.5" data-picker-failure>
                    <span class="min-w-0 flex-1 text-field text-text-2">{{ picker.failure }}</span>
                    <SecondaryButton size="small" @click="read('')">
                        {{ translate("integrations.frontend.chat_panel.try_again") }}
                    </SecondaryButton>
                </div>
            </template>
            <template v-if="picker?.notReached && isEmpty">
                <div class="flex items-center gap-3 rounded-card border border-border px-3 py-2.5" data-not-reached>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-field font-medium text-text">{{ picker.notReached }}</span>
                        <span class="block text-small text-text-3">
                            {{ translate("integrations.frontend.chat_panel.not_reached") }}
                        </span>
                    </span>
                    <SecondaryButton size="small" :href="manageHref">
                        {{ translate("integrations.frontend.chat_panel.manage") }}
                    </SecondaryButton>
                </div>
            </template>
            <template v-else-if="isEmpty && query !== ''">
                <p class="m-0 text-field text-text-3" data-nothing-found>
                    {{ translate("integrations.frontend.chat_panel.nothing_found", { words: words.trim() }) }} ·
                    {{ translate("integrations.frontend.chat_panel.paste") }}
                </p>
            </template>
            <template v-if="picker?.isCutOff && query === ''">
                <p class="m-0 text-small text-text-3">
                    {{ translate("integrations.frontend.chat_panel.cut_off") }}
                </p>
            </template>
        </div>
        <footer class="sticky bottom-0 flex items-center gap-2 border-t border-line bg-bg px-4 py-2.5">
            <span class="flex-1 text-small text-text-3">
                {{ translate("integrations.frontend.chat_panel.on_list", { count }) }}
            </span>
            <PrimaryButton size="small" @click="$emit('close')">
                {{ translate("integrations.frontend.chat_panel.done") }}
            </PrimaryButton>
        </footer>
    </div>
</template>
