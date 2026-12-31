<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import ReceiverChoiceGroup from "@components/dialog/ReceiverChoiceGroup.vue";
import DialogWay from "@components/dialog/DialogWay.vue";
import Checkbox from "@components/form/Checkbox.vue";
import SearchField from "@components/form/SearchField.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import type { ReceiverChoiceData, RecordReceiversData } from "@/generated/types/core";
import { provideStepFooter } from "@shared/stepFooter";
import { translate } from "@shared/translate";
import { date } from "@shared/format";
import { useDialog } from "@shared/useDialog";
import { useSavedInTurn } from "@shared/useSavedInTurn";

/**
 * With whom a record is shared, or where it goes: the choices under their title, found by their name, here or by the
 * server. A choice of several is saved at once; the one chosen is sent by the button at the end.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content?: RecordReceiversData;
}>();

const CANCEL = translate("core.frontend.words.cancel");
const BACK = translate("core.frontend.words.back");
const SEARCH_DELAY_MILLISECONDS = 250;

// ----------[ State ]----------

const words = ref("");
const way = ref<"agents" | "section" | null>(null);
const chosen = ref<string[]>([]);
const staysShared = ref(true);
const footer = useTemplateRef<HTMLElement>("footer");
let cancelSearch: (() => void) | null = null;

// ----------[ Composables ]----------

const { close, reload } = useDialog();
const { isSaving, save } = useSavedInTurn();

// ----------[ Computed ]----------

const section = computed(() => props.content?.section);
const shownWay = computed(() => (section.value ? way.value : "agents"));

const groups = computed(() => {
    const wanted = props.content?.searchesServer ? "" : words.value.trim().toLowerCase();

    return (props.content?.groups ?? [])
        .map((group) => ({ ...group, choices: group.choices.filter((choice) => namesOf(choice).includes(wanted)) }))
        .filter((group) => group.choices.length > 0);
});

// ----------[ Watchers ]----------

watch(() => props.content, takeChosen, { immediate: true });

watch(
    () => section.value?.isUnderWay,
    (isUnderWay) => {
        if (isUnderWay && way.value === null) way.value = "section";
    },
    { immediate: true },
);

// ----------[ Lifecycle ]----------

provideStepFooter(
    footer,
    computed(() => shownWay.value ?? "ways"),
);

// ----------[ Methods ]----------

function takeChosen(content: RecordReceiversData | undefined): void {
    if (isSaving.value) return;

    const choices = content?.groups.flatMap((group) => group.choices) ?? [];

    chosen.value = choices.filter((choice) => choice.isChosen).map((choice) => choice.value);
}

function namesOf(choice: ReceiverChoiceData): string {
    return `${choice.label} ${choice.detail ?? ""}`.toLowerCase();
}

function search(typed: string): void {
    cancelSearch?.();
    reload({ only: ["groups"], data: { words: typed }, onCancelToken: (token) => (cancelSearch = token.cancel) });
}

function choose(value: string): void {
    if (!props.content?.takesSeveral) {
        chosen.value = [value];

        return;
    }

    share(chosen.value.includes(value) ? chosen.value.filter((other) => other !== value) : [...chosen.value, value]);
}

function share(audiences: string[]): void {
    if (!props.content) return;

    chosen.value = audiences;
    save(props.content.action, { audiences });
}

function send(): void {
    if (!props.content) return;

    const isKept = props.content.keepLabel !== null && staysShared.value;

    save(props.content.action, { [props.content.field]: chosen.value[0], staysShared: isKept }, close);
}
</script>

<template>
    <OpenedDialog size="md" fills-phone keeps-bar :title="content?.title">
        <template v-if="content">
            <div class="flex h-full flex-col" data-record-receivers>
                <template v-if="content.line">
                    <p class="m-0 truncate px-4 pt-3 text-small text-text-3" data-receivers-line>{{ content.line }}</p>
                </template>
                <template v-if="content.note">
                    <p class="m-0 px-4 pt-2 text-small text-text-2" data-receivers-note>{{ content.note }}</p>
                </template>
                <template v-if="section && shownWay === null">
                    <div class="grid gap-3 p-4" data-share-ways>
                        <DialogWay
                            icon="agents"
                            :label="translate('core.frontend.share.agents')"
                            :line="translate('core.frontend.share.agents_line')"
                            data-share-agents
                            @click="way = 'agents'"
                        />
                        <DialogWay
                            :icon="section.icon"
                            :label="section.label"
                            :line="
                                section.activeUntil
                                    ? translate('core.frontend.share.active', { date: date(section.activeUntil) })
                                    : section.line
                            "
                            data-share-section
                            @click="way = 'section'"
                        />
                    </div>
                </template>
                <template v-if="section && shownWay === 'section'">
                    <PageComponent :named="section.component" :content="section.content" />
                </template>
                <div v-if="shownWay === 'agents'" class="px-3 pt-3 pb-2">
                    <SearchField
                        v-model="words"
                        inset
                        :label="content.searchLabel"
                        :search-delay="content.searchesServer ? SEARCH_DELAY_MILLISECONDS : undefined"
                        @search="search"
                    />
                </div>
                <div v-if="shownWay === 'agents'" class="min-h-0 flex-1 overflow-y-auto px-2 pb-2">
                    <template v-for="group in groups" :key="group.title">
                        <ReceiverChoiceGroup
                            :group="group"
                            :chosen="chosen"
                            :takes-several="content.takesSeveral"
                            @choose="choose"
                        />
                    </template>
                    <template v-if="groups.length === 0">
                        <p class="m-0 px-2 py-3 text-field text-text-3" data-no-receivers>{{ content.emptyLabel }}</p>
                    </template>
                </div>
                <template v-if="content.keepLabel">
                    <label class="flex items-center gap-2.5 border-t border-line px-4 py-3 text-field" data-keep-shared>
                        <Checkbox v-model="staysShared" />
                        {{ content.keepLabel }}
                    </label>
                </template>
            </div>
        </template>
        <template v-if="section && shownWay !== null" #secondary>
            <GhostButton data-share-back @click="way = null">{{ BACK }}</GhostButton>
        </template>
        <template #actions>
            <div ref="footer" class="flex min-h-8 flex-1 items-center justify-end gap-2" data-step-footer></div>
            <template v-if="content?.clearLabel && shownWay === 'agents'">
                <GhostButton :disabled="chosen.length === 0" data-stop-sharing @click="share([])">
                    {{ content.clearLabel }}
                </GhostButton>
            </template>
            <template v-if="content?.submitLabel">
                <GhostButton @click="close">{{ CANCEL }}</GhostButton>
                <PrimaryButton :disabled="chosen.length === 0" :pending="isSaving" data-hand-over @click="send">
                    {{ content.submitLabel }}
                </PrimaryButton>
            </template>
        </template>
    </OpenedDialog>
</template>
