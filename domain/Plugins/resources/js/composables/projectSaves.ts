import { inject, provide, ref, type InjectionKey, type Ref } from "vue";
import type { CheckRuns, PluginRefusalData, PluginSettingData, RunSchedule } from "@generated/types/plugins";
import { createChangeQueue, useSaveStatus, type SaveStatus } from "@shared/savedChange";
import { refusalIn } from "./pluginRefusal";

/** What a project can change of a plugin; only what is in it is saved. */
export type ProjectChange = {
    checkRuns?: CheckRuns;
    wholeRuns?: RunSchedule;
    checked?: string[];
    leftOut?: string[];
    settings?: Record<string, PluginSettingData["value"]>;
};

/**
 * What the part that saves does once the change is saved, or once it is not, whether it was refused or got lost. The page
 * shows why a change was refused, unless the part takes the reason itself. A reason can get lost on its way, so a part
 * that knows whether its change is in the page that came back says so.
 */
export type SaveAnswer = {
    isInPage?: () => boolean;
    take?: () => void;
    fail?: () => void;
    refuse?: (reason: string) => void;
};

/** Saves one change of the page. A change that builds on what the page shows is worked out once its turn comes. */
export type SaveChange = (change: ProjectChange | (() => ProjectChange), answer?: SaveAnswer) => void;

/** Where changes are sent, and the revision of the choice they are made on. */
export type SaveTarget = {
    href: string | null;
    seenRevision: number;
};

/** How the changes of a project's page are doing. */
export type ProjectSaves = {
    status: Ref<SaveStatus>;
    refusal: Ref<PluginRefusalData | null>;
    save: SaveChange;
};

const projectSavesKey: InjectionKey<SaveChange> = Symbol("projectSaves");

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

    function showReason(reason: string): void {
        refusal.value = { title: reason, detail: null, isWarning: true };
    }

    function save(change: ProjectChange | (() => ProjectChange), answer: SaveAnswer = {}): void {
        const { href } = target();
        if (href === null) return;

        refusal.value = null;

        send({
            request: () => {
                const changed = typeof change === "function" ? change() : change;

                return { href, data: { ...changed, seenRevision: target().seenRevision }, only: ["choice"] };
            },
            show: (saveStatus) => {
                show(saveStatus);

                if (saveStatus === "idle") answer.fail?.();
            },
            take: (page) => {
                refusal.value = refusalIn(page.flash);

                if (refusal.value !== null || answer.isInPage?.() === false) return false;

                answer.take?.();

                return true;
            },
            refuse: answer.refuse ?? showReason,
        });
    }

    provide(projectSavesKey, save);

    return { status, refusal, save };
}

/** Saves a change of the page the part stands on. */
export function useProjectSave(): SaveChange {
    const save = inject(projectSavesKey);

    if (save === undefined) throw new ProjectSavesMissing();

    return save;
}
