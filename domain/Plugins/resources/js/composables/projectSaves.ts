import { inject, provide, ref, type InjectionKey, type Ref } from "vue";
import type { CheckRuns, PluginRefusalData, PluginSettingData, WholeChecks } from "@generated/types/plugins";
import { createChangeQueue, useSaveStatus, type SaveStatus } from "@shared/savedChange";
import { refusalIn } from "./pluginRefusal";

/** What a project can change of a plugin; only what is in it is saved. */
export type ProjectChange = {
    checkRuns?: CheckRuns;
    wholeChecks?: WholeChecks;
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

/** A part that saves stands outside the page of a project's plugin. */
export class ProjectSavesMissing extends Error {
    constructor() {
        super("A part that saves a plugin's settings stands outside the page of a project's plugin.");
    }
}

/**
 * Has the parts of the page save each change at once. One save runs at a time, since each is made on the revision the
 * one before it left.
 */
export function provideProjectSaves(target: () => SaveTarget): ProjectSaves {
    const { status, show } = useSaveStatus();
    const refusal = ref<PluginRefusalData | null>(null);
    const send = createChangeQueue();

    function save(change: ProjectChange): void {
        const { href } = target();
        if (href === null) return;

        refusal.value = null;

        send({
            request: () => ({ href, data: { ...change, seenRevision: target().seenRevision }, only: ["choice"] }),
            show,
            take: (page) => {
                refusal.value = refusalIn(page.flash);

                return refusal.value === null;
            },
            refuse: (reason) => (refusal.value = { title: reason, detail: null, isWarning: true }),
        });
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
