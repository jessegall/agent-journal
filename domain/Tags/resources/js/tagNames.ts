import type { TagChoiceData } from "@generated/types/tags";

/** How many tags the list shows while nothing is typed. */
const SHOWN_LIMIT = 20;

/** What a name can end in and still mean the same. */
const ENDINGS = ["s", "es", "ing"];

/** What two spellings of one name share, as the server compares them. */
export function keyOf(name: string): string {
    const key = name.toLowerCase().replace(/[\s\-_]+/gu, "");

    return /[\p{L}\p{N}]/u.test(key) ? key : "";
}

/** The keys of the names that differ from the typed one by an ending alone, such as repairs for repair. */
export function closeNamesOf(name: string): string[] {
    const key = keyOf(name);
    const shorter = ENDINGS.filter((ending) => key.endsWith(ending)).map((ending) => key.slice(0, -ending.length));

    return [...ENDINGS.map((ending) => `${key}${ending}`), ...shorter];
}

/** The tags to choose from: without words those the record has and then the most used, and otherwise every one that holds the words. */
export function foundTags(tags: TagChoiceData[], tickedIds: string[], words: string): TagChoiceData[] {
    const key = keyOf(words);

    if (key !== "") {
        const close = closeNamesOf(words);

        return tags.filter((tag) => keyOf(tag.name).includes(key) || close.includes(keyOf(tag.name)));
    }

    const ticked = tags.filter((tag) => tickedIds.includes(tag.id));
    const others = tags.filter((tag) => !tickedIds.includes(tag.id));

    return [...ticked, ...others].slice(0, Math.max(SHOWN_LIMIT, ticked.length));
}
