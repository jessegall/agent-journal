<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import Icon from "@components/icon/Icon.vue";
import { usePartAsked } from "@components/reader/readerPart";
import type { PanelCommentData, RecordCommentsData } from "@generated/types/comments";
import { addressedWordsKey } from "@shared/quotedWords";
import { prefersReducedMotion } from "@shared/reducedMotion";
import { translate } from "@shared/translate";
import { talksOf, type CommentTalk } from "../../commentTalks";
import { useLitQuote } from "../../composables/useLitQuote";
import CommentField from "../comment/CommentField.vue";
import ResolvedLine from "../comment/ResolvedLine.vue";
import RecordTalk from "./RecordTalk.vue";

/**
 * The comments on a record as a section of its page: the talks from old to new, those that were dealt with behind a line,
 * and the field for a new one, which says who reads it. The newest talks show when there are many. One talk on a page of
 * its own shows also once it was dealt with, and leaves its words and new comments to the record they are on.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    part: Pick<RecordCommentsData, "comments">;
    text: HTMLElement | null;
    isOneTalk?: boolean;
}>();

const emit = defineEmits<{
    show: [];
}>();

const SHOWN_TALKS = 3;

// ----------[ State ]----------

const place = useTemplateRef<HTMLElement>("place");
const field = useTemplateRef<InstanceType<typeof CommentField>>("field");
const areAllShown = ref(false);
const areSettledShown = ref(props.isOneTalk);
const answeredKey = ref<string | null>(null);
const resolvedKeys = ref<string[]>([]);
const drafts = ref<Record<string, string>>({});
const form = useForm({});

// ----------[ Composables ]----------

const lightQuote = useLitQuote(() => props.text);

// ----------[ Computed ]----------

const talks = computed(() => talksOf(props.part.comments.comments));
const openCount = computed(() => talks.value.filter(isOpen).length);
const listed = computed(() => talks.value.filter((talk) => isOpen(talk) || isJustResolved(talk)));
const settled = computed(() => talks.value.filter((talk) => talk.start.isResolved && !isJustResolved(talk)));

const olderCount = computed(() =>
    areAllShown.value || listed.value.length <= SHOWN_TALKS + 1 ? 0 : listed.value.length - SHOWN_TALKS,
);

const shownTalks = computed(() => listed.value.slice(olderCount.value));

// ----------[ Lifecycle ]----------

onMounted(showAddressed);

usePartAsked(place, ({ isWriting }) => {
    if (isWriting && props.isOneTalk) answeredKey.value = talks.value.at(0)?.key ?? null;

    const target = isWriting ? field.value?.$el : place.value;

    target?.scrollIntoView({
        block: isWriting ? "center" : "start",
        behavior: prefersReducedMotion() ? "instant" : "smooth",
    });

    if (isWriting) field.value?.focus();
});

// ----------[ Methods ]----------

async function showAddressed(): Promise<void> {
    const talk = talks.value.find(({ key }) => key === addressedWordsKey());

    if (talk === undefined) return;

    areSettledShown.value = talk.start.isResolved;
    await nextTick();
    place.value?.querySelector(`[data-talk="${talk.key}"]`)?.scrollIntoView({ block: "center" });
    lightQuote(talk.start);
}

function showQuote(comment: PanelCommentData): void {
    if (props.isOneTalk) emit("show");
    else lightQuote(comment);
}

function isJustResolved(talk: CommentTalk): boolean {
    return resolvedKeys.value.includes(talk.key);
}

function isOpen(talk: CommentTalk): boolean {
    return !talk.start.isResolved && !isJustResolved(talk);
}

function forget(talk: CommentTalk): void {
    resolvedKeys.value = resolvedKeys.value.filter((key) => key !== talk.key);
}

function resolve(talk: CommentTalk): void {
    if (form.processing || talk.start.resolveHref === null) return;

    resolvedKeys.value = [...resolvedKeys.value, talk.key];
    form.post(talk.start.resolveHref, {
        async: true,
        preserveState: true,
        preserveScroll: true,
        onError: () => forget(talk),
    });
}

function reopen(talk: CommentTalk): void {
    if (form.processing || talk.start.reopenHref === null) return;

    form.post(talk.start.reopenHref, {
        async: true,
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => forget(talk),
    });
}
</script>

<template>
    <div ref="place" class="scroll-mt-4" data-record-comments>
        <TitledSection
            :title="translate('comments.frontend.section.title')"
            :level="3"
            :count="openCount || undefined"
            compact
        >
            <div>
                <template v-if="olderCount > 0">
                    <BaseButton
                        class="flex h-7 items-center rounded-control text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-10"
                        data-older-talks
                        @click="areAllShown = true"
                    >
                        {{ translate("comments.frontend.section.older", { count: olderCount }) }}
                    </BaseButton>
                </template>
                <template v-for="talk in shownTalks" :key="talk.key">
                    <template v-if="isJustResolved(talk)">
                        <ResolvedLine class="border-t border-line" @undo="reopen(talk)" />
                    </template>
                    <template v-else>
                        <RecordTalk
                            v-model:draft="drafts[talk.key]"
                            :talk="talk"
                            :is-answering="answeredKey === talk.key"
                            @answer="answeredKey = talk.key"
                            @stop="answeredKey = null"
                            @resolve="resolve(talk)"
                            @show="showQuote"
                        />
                    </template>
                </template>
                <template v-if="settled.length > 0">
                    <BaseButton
                        class="flex h-9 w-full items-center gap-1.5 border-t border-line text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-11"
                        :aria-expanded="areSettledShown"
                        data-settled-talks
                        @click="areSettledShown = !areSettledShown"
                    >
                        <Icon name="chevron" :size="12" :class="{ 'rotate-90': areSettledShown }" />
                        {{ translate("comments.frontend.section.resolved_count", { count: settled.length }) }}
                    </BaseButton>
                    <template v-if="areSettledShown">
                        <template v-for="talk in settled" :key="talk.key">
                            <RecordTalk :talk="talk" :is-answering="false" @reopen="reopen(talk)" @show="showQuote" />
                        </template>
                    </template>
                </template>
                <template v-if="!isOneTalk">
                    <CommentField
                        ref="field"
                        :class="talks.length > 0 ? 'border-t border-line pt-3' : 'pt-1'"
                        :href="part.comments.sendHref"
                        :placeholder="translate('comments.frontend.panel.write')"
                        :submit="translate('comments.frontend.panel.comment')"
                        is-lean
                    />
                </template>
            </div>
        </TitledSection>
    </div>
</template>
