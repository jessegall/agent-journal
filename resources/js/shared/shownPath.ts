import { usePage } from "@inertiajs/vue3";

/** A copy of a project that git keeps inside it, which reads as the project itself. */
const WORKING_COPY = String.raw`(?:/\.claude/worktrees/[^/\s"';&|)]+)?`;

/** What may stand right before a path in a text; a longer path that only ends the same way is another one. */
const BEFORE = String.raw`(?<![\w./~-])`;

/** What ends a folder's name, so a folder that only starts the same way is another one. */
const END = String.raw`(?=$|[\s"'\x60;:&|)\],])`;

/** The folder as a pattern, in which a * stands for any one name. */
function escaped(text: string): string {
    return text.replace(/[.+?^${}()|[\]\\]/g, String.raw`\$&`).replaceAll("*", String.raw`[^/\s"';&|)]+`);
}

/** The three patterns of a folder: going to it first, the folder itself, and what stands before a path in it. */
type FolderPatterns = { goingThere: RegExp; itself: RegExp; before: RegExp };

const known = new Map<string, FolderPatterns>();

/** The patterns of the folder, made once, as every line of a chat asks for them. */
function patternsOf(folder: string): FolderPatterns {
    const made = known.get(folder);

    if (made !== undefined) return made;

    const project = BEFORE + escaped(folder) + WORKING_COPY;

    const patterns = {
        goingThere: new RegExp(String.raw`^cd (["']?)${project}/?\1\s*(?:;|&&|\n)\s*(?=\S)`),
        itself: new RegExp(`${project}/?${END}`, "g"),
        before: new RegExp(`${project}/(?=[^\\s"'\`;:&|)\\],])`, "g"),
    };

    known.set(folder, patterns);

    return patterns;
}

/**
 * The text as it is shown: every path in it starts at the root of its project, and going to the project first is left out,
 * as that is where an agent works. A path outside the projects stays whole.
 */
export function withoutProjectFolders(text: string, folders: readonly string[]): string {
    const longestFirst = [...folders].sort((first, second) => second.length - first.length);

    return longestFirst.reduce((shown, folder) => {
        const { goingThere, itself, before } = patternsOf(folder);

        return shown.replace(goingThere, "").replace(itself, ".").replace(before, "");
    }, text);
}

/** Shows texts of the page without the folders of its projects; what is copied or opened keeps the whole path. */
export function useShownPaths(): { shown: (text: string) => string } {
    const page = usePage();

    return { shown: (text) => withoutProjectFolders(text, page.props.shell.projectFolders) };
}
