import { computed, readonly, ref, shallowReactive } from "vue";
import type { ImageBlockData } from "@generated/types/toolkits";

/** The toolkits an image was saved with, and those on it since, from the top down. */
class Stack {
    constructor(
        readonly saved: readonly ImageBlockData[],
        readonly blocks: readonly ImageBlockData[],
    ) {}

    /** Whether the toolkits differ from the saved ones; their order alone is no difference. */
    get isChanged(): boolean {
        const saved = new Set(this.saved.map(pinOf));

        return this.blocks.length !== saved.size || this.blocks.some((block) => !saved.has(pinOf(block)));
    }

    with(blocks: readonly ImageBlockData[]): Stack {
        return new Stack(this.saved, blocks);
    }
}

/** The images that were opened, by the record they belong to; one with changes stays until it is saved or they are discarded. */
const stacks = shallowReactive(new Map<string, Stack>());

/** A toolkit dropped on an image that is not open yet, put on it once it opens. */
const waiting = new Map<string, ImageBlockData>();

const openId = ref<string | null>(null);

/** The image a user came from, until they go back to all images. */
const lastId = ref<string | null>(null);

export function pinOf(block: ImageBlockData): string {
    return `${block.key}@${block.version}`;
}

/**
 * The toolkits on the open image and every change to them that is not saved yet, shared by the image's card and the list
 * of toolkits beside it. Changes stay while another page of the toolkits is open.
 */
export function useImageStack() {
    const stack = computed(() => stacks.get(openId.value ?? ""));
    const blocks = computed(() => stack.value?.blocks ?? []);
    const savedPins = computed(() => new Set((stack.value?.saved ?? []).map(pinOf)));
    const pins = computed(() => blocks.value.map(pinOf));
    const isOpen = computed(() => openId.value !== null);
    const isChanged = computed(() => stack.value?.isChanged ?? false);

    const takenOut = computed(() => {
        const keys = new Set(blocks.value.map((block) => block.key));

        return (stack.value?.saved ?? []).filter((block) => !keys.has(block.key));
    });

    function replace(next: readonly ImageBlockData[]): void {
        if (openId.value === null || stack.value === undefined) return;

        stacks.set(openId.value, stack.value.with(next));
    }

    function add(block: ImageBlockData, position = 0): void {
        if (blocks.value.some((held) => held.key === block.key)) return;

        replace([...blocks.value.slice(0, position), block, ...blocks.value.slice(position)]);
    }

    return {
        blocks,
        pins,
        isOpen: readonly(isOpen),
        isChanged,
        takenOut,
        add,
        replace,

        /** Opens the image with the toolkits it was saved with; changes made to it before stay. */
        open(recordId: string, saved: readonly ImageBlockData[]): void {
            const known = stacks.get(recordId);
            const dropped = waiting.get(recordId);

            stacks.set(recordId, new Stack(saved, known?.isChanged ? known.blocks : saved));
            openId.value = recordId;
            lastId.value = recordId;
            waiting.delete(recordId);

            if (dropped) add(dropped);
        },

        close(): void {
            openId.value = null;
        },

        /** Hands the toolkits of the open image to another record's image, to be saved there once that opens. */
        moveTo(recordId: string): void {
            stacks.set(recordId, new Stack([], blocks.value));
        },

        /** Puts the toolkit on an image once that opens. */
        addOnOpen: (recordId: string, block: ImageBlockData) => waiting.set(recordId, block),

        has: (key: string): boolean => blocks.value.some((block) => block.key === key),

        isAdded: (key: string): boolean =>
            blocks.value.some((block) => block.key === key && !savedPins.value.has(pinOf(block))),

        remove: (key: string): void => replace(blocks.value.filter((block) => block.key !== key)),

        /** Moves a toolkit to stand before the one at the place now, or last at the place after all. */
        move(key: string, position: number): void {
            const from = blocks.value.findIndex((block) => block.key === key);
            const moved = blocks.value[from];

            if (moved === undefined) return;

            const others = blocks.value.filter((block) => block.key !== key);
            const to = Math.max(0, Math.min(others.length, position > from ? position - 1 : position));

            replace([...others.slice(0, to), moved, ...others.slice(to)]);
        },

        /** Takes the newest version of a toolkit in its place. */
        renew(key: string, version: number): void {
            replace(blocks.value.map((block) => (block.key === key ? { ...block, version } : block)));
        },

        reset: (): void => replace(stack.value?.saved ?? []),
    };
}

/** The image that was open last, and whether an image has a toolkit on it, saved or not; unknown for one never opened. */
export function useLastImage() {
    return {
        lastId: readonly(lastId),
        holds: (recordId: string, key: string): boolean | undefined =>
            stacks.get(recordId)?.blocks.some((block) => block.key === key),
        forget: (): void => void (lastId.value = null),
    };
}

/** Which images have changes that are not saved. */
export function useUnsavedImages() {
    return {
        isUnsaved: (recordId: string): boolean => stacks.get(recordId)?.isChanged ?? false,
        hasUnsaved: (): boolean => [...stacks.values()].some((held) => held.isChanged),
        forget: (): void => stacks.clear(),
    };
}
