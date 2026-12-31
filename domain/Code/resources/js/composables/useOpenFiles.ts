import { router, usePage } from "@inertiajs/vue3";
import { computed, ref, watch, type ComputedRef, type Ref } from "vue";
import { forgetClosedFolds } from "@components/code/keptFolds";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { PRIVATE } from "@shared/privateStorage";
import { foldersAbove } from "../fileTree";

/** What is kept of a project: its tabs and its open folders. */
type KeptFiles = { tabs: string[]; folders: string[] };

const MOST_TABS = 30;
const MOST_FOLDERS = 40;

function keptFrom(decoded: unknown): KeptFiles | null {
    const { tabs, folders } = (decoded ?? {}) as Partial<KeptFiles>;

    return Array.isArray(tabs) && Array.isArray(folders) ? { tabs, folders } : null;
}

/** The file an address of the editor names; none for the editor without a file. */
export function pathInAddress(url: string, address: string): string | null {
    const [pathname] = url.split(/[?#]/);
    const base = new URL(address, window.location.origin).pathname;
    const path = pathname.startsWith(`${base}/`) ? pathname.slice(base.length + 1) : "";

    return path === "" ? null : path.split("/").map(decodeURIComponent).join("/");
}

/** The address of the editor with the file open, in the same folder. */
export function addressOfFile(address: string, path: string | null): string {
    const { pathname, search } = new URL(address, window.location.origin);
    const steps = path === null ? [] : path.split("/").map(encodeURIComponent);

    return [pathname, ...steps].join("/") + search;
}

/**
 * The files that are open in tabs, the one in front, which is the one in the address, and the open folders. The browser
 * finds them again for each project and each copy.
 */
export function useOpenFiles(
    filesKey: string | null,
    address: string,
): {
    tabs: Ref<string[]>;
    folders: Ref<string[]>;
    current: ComputedRef<string | null>;
    open: (path: string, line?: number | null) => void;
    close: (path: string) => void;
    closeOthers: (path: string) => void;
    closeLeft: (path: string) => void;
    closeRight: (path: string) => void;
    closeAll: () => void;
    move: (path: string, before: string | null) => void;
    toggleFolder: (path: string) => void;
} {
    const page = usePage();
    const storageKey = `${PRIVATE}code-files:${filesKey}`;
    const kept = readStoredJson("local", storageKey, keptFrom) ?? { tabs: [], folders: [] };
    const tabs = ref(kept.tabs);
    const folders = ref(kept.folders);
    const current = computed(() => pathInAddress(page.url, address));

    watch(current, show, { immediate: true });
    // A file that is closed opens afresh: the folds of a tab go with it, after its editor has kept them.
    watch(tabs, () => forgetClosedFolds(address, tabs.value), { flush: "post" });
    watch([tabs, folders], () => keepStoredJson("local", storageKey, { tabs: tabs.value, folders: folders.value }));

    // However a file came in the address, it has a tab and its folders are open.
    function show(path: string | null, before?: string | null): void {
        if (path === null) return;

        if (!tabs.value.includes(path)) {
            const place = tabs.value.indexOf(before ?? "") + 1 || tabs.value.length;

            tabs.value = tabs.value.toSpliced(place, 0, path).slice(-MOST_TABS);
        }

        openFolders(foldersAbove(path).filter((folder) => folder !== ""));
    }

    function openFolders(paths: string[]): void {
        const added = paths.filter((path) => !folders.value.includes(path));

        if (added.length > 0) folders.value = [...folders.value, ...added].slice(-MOST_FOLDERS);
    }

    function visit(path: string | null, line: number | null = null): void {
        if (path !== current.value || line !== null) {
            const lines = line === null ? "" : `#L${line}`;

            router.push({ url: `${addressOfFile(address, path)}${lines}`, preserveState: true, preserveScroll: true });
        }
    }

    function close(path: string): void {
        const place = tabs.value.indexOf(path);
        const left = tabs.value.filter((tab) => tab !== path);

        tabs.value = left;

        if (path === current.value) visit(left[Math.min(place, left.length - 1)] ?? null);
    }

    function closeOthers(path: string): void {
        tabs.value = [path];
        visit(path);
    }

    function closeLeft(path: string): void {
        closeBut(path, tabs.value.slice(tabs.value.indexOf(path)));
    }

    function closeRight(path: string): void {
        closeBut(path, tabs.value.slice(0, tabs.value.indexOf(path) + 1));
    }

    /** Keeps only the tabs that stay; when the open file closes with the others, the one asked about opens. */
    function closeBut(path: string, staying: string[]): void {
        tabs.value = staying;

        if (current.value !== null && !staying.includes(current.value)) visit(path);
    }

    function closeAll(): void {
        tabs.value = [];
        visit(null);
    }

    function move(path: string, before: string | null): void {
        const others = tabs.value.filter((tab) => tab !== path);
        const place = before === null ? others.length : others.indexOf(before);

        tabs.value = others.toSpliced(place, 0, path);
    }

    function toggleFolder(path: string): void {
        if (folders.value.includes(path)) folders.value = folders.value.filter((folder) => folder !== path);
        else openFolders([path]);
    }

    return {
        tabs,
        folders,
        current,
        open: visit,
        close,
        closeOthers,
        closeLeft,
        closeRight,
        closeAll,
        move,
        toggleFolder,
    };
}
