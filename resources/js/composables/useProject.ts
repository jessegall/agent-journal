import { router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { forgetStored, keepStored, readStored } from "@shared/browserStorage";
import type { ProjectResource } from "@/generated/types/projects";

/**
 * The header every visit names the tab's chosen project by.
 */
export const PROJECT_HEADER = "X-Journal-Project";

// Each tab keeps its own choice in its session storage, so a reload keeps it and the address never holds it.
const STORAGE_KEY = "journal.project";

/**
 * The project this tab chose, or null when it shows every project.
 */
function storedChoice(): string | null {
    return readStored("session", STORAGE_KEY);
}

/**
 * Keeps a project as this tab's choice, or every project with null.
 */
function keepChoice(projectId: string | null): void {
    if (projectId === null) {
        forgetStored("session", STORAGE_KEY);

        return;
    }

    keepStored("session", STORAGE_KEY, projectId);
}

/**
 * Makes every visit, form post and partial reload name the tab's choice in its header. A visit that names a project
 * itself, such as a notification's link, makes that project the tab's choice. A page the server drew for another
 * choice than the tab's, as a reload or a first visit is, is read again under the tab's choice.
 */
export function followProjectChoice(): void {
    router.on("before", (event) => {
        const headers = event.detail.visit.headers;
        const named = headers[PROJECT_HEADER];

        if (named !== undefined) {
            keepChoice(named);

            return;
        }

        const stored = storedChoice();

        if (stored !== null) {
            headers[PROJECT_HEADER] = stored;
        }
    });

    router.on("navigate", (event) => {
        const props = event.detail.page.props;
        const drawnFor = props.selectedProject ?? null;
        const isListed = props.projects.some((project) => project.id === storedChoice());

        if (!isListed) {
            keepChoice(null);
        }

        if (storedChoice() !== drawnFor) {
            router.reload();
        }
    });
}

/**
 * Chooses a project, or every project with null: the visits still under way are dropped, so no answer of the
 * earlier choice lands, and the same page opens again at its start under the new one.
 */
function choose(projectId: string | null): void {
    keepChoice(projectId);
    router.cancelAll();
    router.visit(window.location.pathname, {
        preserveState: false,
        preserveScroll: false,
        // A record outside the chosen project is not found in it: the switch opens its section's list instead.
        onHttpException: (response) => {
            if (response.status !== 404) {
                return;
            }

            router.visit(sectionOf(window.location.pathname), { preserveState: false });

            return false;
        },
    });
}

/**
 * The list a page belongs to, the first part of its path: /notes for /notes/2, /documents for /documents/docs/2.
 */
function sectionOf(path: string): string {
    return `/${path.split("/").filter((segment) => segment !== "")[0] ?? ""}`;
}

/**
 * The headers of a visit that opens a record of a project, making that project the tab's choice; none for a record
 * of no project, which opens under the tab's own choice.
 */
export function projectHeaders(projectId: string | null): Record<string, string> {
    return projectId === null ? {} : { [PROJECT_HEADER]: projectId };
}

export function currentProjectHeaders(): Record<string, string> {
    return projectHeaders(storedChoice());
}

/**
 * A project's name, with its number beside it when another project shares the name.
 */
export function projectLabel(project: ProjectResource, projects: ProjectResource[]): string {
    const isShared = projects.some((different) => different.id !== project.id && different.name === project.name);

    return isShared ? `${project.name} · ${project.number}` : project.name;
}

/**
 * The projects the owner may choose, as the shell shares them, and the choice the server drew the page for; nothing
 * for a guest.
 */
export function useProject() {
    const page = usePage();
    const projects = computed(() => page.props.projects);
    const isOffered = computed(() => page.props.viewer.type === "owner");
    const choice = computed(() => page.props.selectedProject ?? null);
    const selected = computed(() => projects.value.find((project) => project.id === choice.value) ?? null);

    return { projects, isOffered, selected, chosen: choice, choose };
}
