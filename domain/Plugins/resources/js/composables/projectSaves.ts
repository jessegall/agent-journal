import { useForm } from "@inertiajs/vue3";
import type { VisitOptions } from "@inertiajs/core";
import { inject, onBeforeUnmount, provide, ref, type InjectionKey, type Ref } from "vue";
import type { CheckRuns, PluginRefusalData, PluginSettingData } from "@generated/types/plugins";
import { refusalIn } from "./pluginRefusal";

/** Where a save is: under way, just done, or neither. */
export type SaveStatus = "idle" | "saving" | "saved";

/** What a project can change of a plugin; only what is in it is saved. */
export type ProjectChange = {
    checkRuns?: CheckRuns;
    paths?: string[];
    settings?: Record<string, PluginSettingData["value"]>;
};

/** Where changes are sent, and the revision of the choice they are made on. */
export type SaveTarget = {
    href: string | null;
    seenRevision: number;
};

/** How the changes of a project's page are doing. */
export type ProjectSaves = {
    status: Ref<SaveStatus>;
    refusal: Ref<PluginRefusalData | null>;
    save: (change: ProjectChange) => void;
};

const projectSavesKey: InjectionKey<(change: ProjectChange) => void> = Symbol("projectSaves");

export const SAVED_SHOWN_FOR = 1500;

/** How long a text waits after the last key before it saves. */
export const TYPING_PAUSE = 600;

/** A part that saves stands outside the page of a project's plugin. */
export class ProjectSavesMissing extends Error {
    constructor() {
        super("A part that saves a plugin's settings stands outside the page of a project's plugin.");
    }
}

/** Both changes as one, where the later one wins. */
export function mergedChange(first: ProjectChange, later: ProjectChange): ProjectChange {
    const settings = { ...first.settings, ...later.settings };
    const merged = { ...first, ...later };

    return Object.keys(settings).length === 0 ? merged : { ...merged, settings };
}

/**
 * Has the parts of the page save each change at once. One save runs at a time, since each is made on the revision the
 * one before it left; what changes meanwhile goes out together after it.
 */
export function provideProjectSaves(target: () => SaveTarget): ProjectSaves {
    const status = ref<SaveStatus>("idle");
    const refusal = ref<PluginRefusalData | null>(null);
    const form = useForm({});
    let waiting: ProjectChange | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;

    onBeforeUnmount(() => clearTimeout(timer));

    function save(change: ProjectChange): void {
        if (status.value === "saving") {
            waiting = mergedChange(waiting ?? {}, change);

            return;
        }

        send(change);
    }

    function send(change: ProjectChange): void {
        const { href, seenRevision } = target();
        if (href === null) return;

        clearTimeout(timer);
        status.value = "saving";
        refusal.value = null;

        const visit: VisitOptions = {
            only: ["choice"],
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => (refusal.value = refusalIn(page.flash)),
            onError: (errors) => {
                refusal.value = { title: Object.values(errors)[0] ?? "", detail: null, isWarning: true };
            },
            onFinish: finish,
        };

        form.transform(() => ({ ...change, seenRevision })).post(href, visit);
    }

    function finish(): void {
        const next = waiting;
        waiting = null;
        status.value = refusal.value === null ? "saved" : "idle";

        if (next !== null) {
            send(next);
        } else if (status.value === "saved") {
            timer = setTimeout(() => (status.value = "idle"), SAVED_SHOWN_FOR);
        }
    }

    provide(projectSavesKey, save);

    return { status, refusal, save };
}

/** Saves a change of the page the part stands on. */
export function useProjectSave(): (change: ProjectChange) => void {
    const save = inject(projectSavesKey);

    if (save === undefined) throw new ProjectSavesMissing();

    return save;
}
