import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";
import type { TextCommentsData } from "@generated/types/comments";
import { addressedWordsKey, type QuotedWords } from "@shared/quotedWords";
import { talksOf, type CommentTalk } from "../commentTalks";
import { NEW_TALK, openedKey, placedKeys } from "../openComment";

type Comment = TextCommentsData["comments"]["comments"][number];

/**
 * The talk that is open, or the new one that is written in its place: its key, where it stands among the others, a draft
 * for each, and resolving it. One that was just resolved stays open until it is closed, so that can be undone.
 */
export function useOpenedTalk(comments: () => Comment[], written: Ref<QuotedWords | null>) {
    const form = useForm({});
    const resolved = ref<CommentTalk | null>(null);
    const drafts = ref<Record<string, string>>({});

    const talks = computed(() => talksOf(comments()).filter((talk) => talk.key !== resolved.value?.key));

    const orderedTalks = computed(() => [
        ...placedKeys.value.flatMap((key) => talks.value.filter((talk) => talk.key === key)),
        ...talks.value.filter((talk) => talk.start.quote !== null && !placedKeys.value.includes(talk.key)),
        ...talks.value.filter((talk) => talk.start.quote === null),
    ]);

    const talk = computed(() => resolved.value ?? talks.value.find(({ key }) => key === openedKey.value) ?? null);
    const key = computed(() => (written.value === null ? (talk.value?.key ?? null) : NEW_TALK));
    const position = computed(() => orderedTalks.value.findIndex((ordered) => ordered.key === key.value) + 1);
    const count = computed(() => orderedTalks.value.length);
    const isResolved = computed(() => resolved.value !== null);
    const isTyped = computed(() => key.value !== null && draft.value.trim() !== "");

    const isGone = computed(
        () => talk.value !== null && talk.value.start.quote !== null && !placedKeys.value.includes(talk.value.key),
    );

    const draft = computed({
        get: () => drafts.value[key.value ?? NEW_TALK] ?? "",
        set: (words) => (drafts.value[key.value ?? NEW_TALK] = words),
    });

    watch(openedKey, (opened) => {
        if (opened !== null) written.value = null;
        if (opened !== resolved.value?.key) resolved.value = null;
    });

    onMounted(() => (openedKey.value = addressedWordsKey() ?? openedKey.value));

    onBeforeUnmount(() => {
        if (talk.value !== null) openedKey.value = null;
    });

    function open(opened: string): void {
        openedKey.value = opened;
    }

    function write(words: QuotedWords | null): void {
        openedKey.value = null;
        written.value = words;
    }

    function step(by: number): void {
        const next = (position.value - 1 + by + count.value) % count.value;

        openedKey.value = orderedTalks.value[next].key;
    }

    function showSent(): void {
        const sent = talks.value.findLast(({ start }) => start.quote === written.value?.words);

        written.value = null;
        openedKey.value = sent?.key ?? null;
    }

    function close(): void {
        delete drafts.value[key.value ?? NEW_TALK];
        written.value = null;
        resolved.value = null;
        openedKey.value = null;
    }

    function resolve(): void {
        if (!talk.value?.start.resolveHref || form.processing) return;

        resolved.value = talk.value;
        form.post(talk.value.start.resolveHref, {
            async: true,
            preserveState: true,
            preserveScroll: true,
            onError: () => (resolved.value = null),
        });
    }

    function undo(): void {
        const reopenHref = resolved.value?.start.reopenHref;

        if (!reopenHref || form.processing) return;

        form.post(reopenHref, {
            async: true,
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => (resolved.value = null),
        });
    }

    return {
        talks,
        talk,
        key,
        position,
        count,
        draft,
        isGone,
        isResolved,
        isTyped,
        open,
        write,
        step,
        showSent,
        close,
        resolve,
        undo,
    };
}
