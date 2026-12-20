import type { Editor } from "@tiptap/core";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";

interface TypedSign {
    start: number;
    end: number;
}

const MOST_LETTERS = 60;

/**
 * A menu that opens at the caret once its sign is typed, narrowed by the letters after it. The arrows move along its items,
 * Enter chooses one and Escape leaves the letters as they are.
 */
export function useTypedMenu<Item>(
    editor: () => Editor,
    pattern: RegExp,
    itemsFor: (letters: string) => Item[],
    choose: (item: Item) => void,
) {
    const letters = ref("");
    const isOpen = ref(false);
    const point = ref({ x: 0, y: 0 });
    const activeIndex = ref(0);
    const items = computed(() => itemsFor(letters.value.toLowerCase()));

    let typed: TypedSign | undefined;
    let leftAt: number | undefined;

    onMounted(() => {
        editor().on("transaction", read);
        editor().view.dom.addEventListener("keydown", press, true);
    });

    onBeforeUnmount(() => {
        if (editor().isDestroyed) return;

        editor().off("transaction", read);
        editor().view.dom.removeEventListener("keydown", press, true);
    });

    watch(items, () => (activeIndex.value = 0));
    watch(isOpen, (opens) => {
        if (!opens && typed) leftAt = typed.start;
    });

    function read(): void {
        const { $from, empty } = editor().state.selection;
        const before = $from.parent.textBetween(
            Math.max(0, $from.parentOffset - MOST_LETTERS),
            $from.parentOffset,
            undefined,
            "\ufffc",
        );
        const found = empty && !$from.parent.type.spec.code ? pattern.exec(before) : null;

        if (!found) return forget();

        const end = $from.pos;
        const start = end - found[0].trimStart().length;

        if (leftAt === start) return;

        const caret = editor().view.coordsAtPos(start);

        typed = { start, end };
        letters.value = found[1];
        point.value = { x: caret.left, y: caret.bottom };
        isOpen.value = editor().isFocused;
    }

    function forget(): void {
        typed = undefined;
        leftAt = undefined;
        isOpen.value = false;
    }

    function press(event: KeyboardEvent): void {
        if (!isOpen.value || items.value.length === 0) return;

        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];

        if (step) {
            activeIndex.value = (activeIndex.value + step + items.value.length) % items.value.length;
        } else if (event.key === "Enter" || event.key === "Tab") {
            take(items.value[activeIndex.value]);
        } else {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
    }

    function take(item: Item): void {
        if (!typed) return;

        editor().chain().focus().deleteRange({ from: typed.start, to: typed.end }).run();
        choose(item);
        forget();
    }

    return { letters, items, isOpen, point, activeIndex, take };
}
