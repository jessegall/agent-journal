import { router, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import type { FolderListingData, FolderMatchesData } from "@generated/types/core";

/**
 * The state of a folder picker: the folders it opened, those it is reading, its search and why the machine could not
 * show them. It reads the page's folderListing and folderMatches props a folder at a time.
 */
export function useFolderPicker() {
    const page = usePage<{ folderListing?: FolderListingData; folderMatches?: FolderMatchesData }>();
    const isPicking = ref(false);
    const rootPath = ref("");
    const children = ref<Record<string, string[]>>({});
    const loadingPaths = ref<string[]>([]);
    const failure = ref<string | null>(null);
    const searchedWords = ref("");
    let cancelSearch: (() => void) | null = null;

    const matches = computed(() => matchedFolders());

    /**
     * The folders that match the words searched for; none while nothing is searched.
     */
    function matchedFolders(): string[] | null {
        const found = page.props.folderMatches;

        if (searchedWords.value === "" || found === undefined || found.words !== searchedWords.value) return null;

        return found.folders;
    }

    /**
     * Opens the picker at the folder given, or at the machine's home folder when none is given.
     */
    function open(path = ""): void {
        cancelSearch?.();
        searchedWords.value = "";
        failure.value = null;
        children.value = {};
        rootPath.value = path;
        isPicking.value = true;
        expand(path);
    }

    /**
     * Reads the folders inside the folder.
     */
    function expand(path: string): void {
        loadingPaths.value = [...loadingPaths.value, path];
        router.reload({
            only: ["folderListing"],
            data: path === "" ? {} : { path },
            preserveErrors: true,
            preserveUrl: true,
            onSuccess: () => keep(path),
            onFinish: () => (loadingPaths.value = loadingPaths.value.filter((loading) => loading !== path)),
        });
    }

    /**
     * Keeps the folders the reload read, or closes the picker with why they could not be read.
     */
    function keep(path: string): void {
        const listing = page.props.folderListing;

        if (listing === undefined) return;
        if (listing.failure !== null) {
            isPicking.value = false;
            failure.value = listing.failure;

            return;
        }
        if (path === "") rootPath.value = listing.path;

        children.value = { ...children.value, [listing.path]: listing.folders };
    }

    /**
     * Searches the machine's folders for the words.
     */
    function search(words: string): void {
        cancelSearch?.();
        searchedWords.value = words.trim();
        if (searchedWords.value === "") return;

        router.reload({
            only: ["folderMatches"],
            data: { words: searchedWords.value },
            preserveErrors: true,
            preserveUrl: true,
            onCancelToken: (token) => (cancelSearch = token.cancel),
        });
    }

    /**
     * Closes the picker.
     */
    function close(): void {
        isPicking.value = false;
    }

    const folderMatches = computed(() => (matches.value === null ? undefined : page.props.folderMatches));
    const matchesLabel = computed(() => folderMatches.value?.label ?? "");
    const noMatchText = computed(() => folderMatches.value?.failure ?? folderMatches.value?.noMatchText ?? "");

    return {
        isPicking,
        rootPath,
        children,
        loadingPaths,
        failure,
        matches,
        matchesLabel,
        noMatchText,
        open,
        expand,
        search,
        close,
    };
}
