import type { WordsPlace } from "@/shared/quotedWords";
import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, ref, type ComputedRef, type Ref } from "vue";
import type { ComposerPropsData } from "@generated/types/chat";
import type { PageComponentData } from "@generated/types/core";

type MessageField = { element: HTMLTextAreaElement | null; focus: () => void };

export type MessageKeys = {
    insertion: ComputedRef<PageComponentData | null>;
    foundKey: ComputedRef<string | null>;
    isInsertionOpen: Ref<boolean>;
    insert: (text: string) => Promise<void>;
    removeFoundKey: () => Promise<void>;
};

/**
 * The first access key that stands in a message, and the ways to take it out: removed, or with a text in its place. Without a key a
 * text is put where the caret stands.
 */
export function useMessageKeys(body: Ref<string>, field: Readonly<Ref<MessageField | null>>): MessageKeys {
    const page = usePage<ComposerPropsData>();
    const isInsertionOpen = ref(false);

    const composer = computed(() => page.props.composer);
    const keyPattern = computed(() => new RegExp(composer.value.keyPattern));
    const foundKey = computed(() => keyPattern.value.exec(body.value)?.[0] ?? null);

    async function replace({ start, end }: WordsPlace, text: string): Promise<void> {
        const caret = start + text.length;

        body.value = body.value.slice(0, start) + text + body.value.slice(end);
        await nextTick();
        field.value?.focus();
        field.value?.element?.setSelectionRange(caret, caret);
    }

    async function replaceFoundKey(key: string, text: string): Promise<void> {
        const start = body.value.indexOf(key);

        await replace({ start, end: start + key.length }, text);
    }

    async function insert(text: string): Promise<void> {
        if (foundKey.value !== null) return replaceFoundKey(foundKey.value, text);

        const end = body.value.length;

        const selected = {
            start: field.value?.element?.selectionStart ?? end,
            end: field.value?.element?.selectionEnd ?? end,
        };

        await replace(selected, text);
    }

    async function removeFoundKey(): Promise<void> {
        if (foundKey.value !== null) await replaceFoundKey(foundKey.value, "");
    }

    return {
        insertion: computed(() => composer.value.insertion),
        foundKey,
        isInsertionOpen,
        insert,
        removeFoundKey,
    };
}
