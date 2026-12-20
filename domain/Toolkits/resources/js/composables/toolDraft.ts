import { translate } from "@shared/translate";
import type { InstallStepChoiceData, ToolEditorData } from "@generated/types/toolkits";

/** One command of a new tool: the name agents type, and the program of its install step it runs. */
export type ToolCommand = {
    name: string;
    program: string;
};

/** A new tool as it is filled in: its name, its install step by key, its commands and what its check runs. */
export type ToolDraft = {
    name: string;
    step: string;
    commands: ToolCommand[];
    probe: string;
};

/** What is wrong with a new tool as it is filled in, the line its form ends with, and whether it can be made. */
export type ToolValues = {
    name: string;
    contents: string[];
    tool: { step: string; commands: Record<string, string>; arguments: string[] };
};

export type ToolReview = {
    nameError: string;
    commandErrors: string[];
    line: string;
    hasErrors: boolean;
    isReady: boolean;
};

/** A new tool with nothing filled in but its check. */
export function emptyTool(editor: ToolEditorData): ToolDraft {
    return { name: "", step: "", commands: [], probe: editor.probe };
}

/** The tool on the install step: named after its first program when it has no name yet, with that program as a command. */
export function withStep(draft: ToolDraft, step: InstallStepChoiceData): ToolDraft {
    const first = step.programs[0] ?? "";
    const commands = first === "" ? [] : [{ name: first, program: first }];

    return { ...draft, step: step.key, name: draft.name || first, commands };
}

/** The programs of the tool's install step that none of its commands runs yet. */
export function unusedPrograms({ step, commands }: ToolDraft, { stepPrograms }: ToolEditorData): string[] {
    const programs = stepPrograms[step] ?? [];

    return programs.filter((program) => !commands.some((command) => command.program === program));
}

/** What is wrong with the tool, and the line that says what it gives or what to do first. */
export function reviewOf({ name: writtenName, step, commands }: ToolDraft, editor: ToolEditorData): ToolReview {
    const name = writtenName.trim();
    const isNameTaken = editor.takenNames[name.toLowerCase()] !== undefined;
    const nameError = isNameTaken ? translate("toolkits.frontend.tool.name_taken", { name }) : "";
    const names = commands.map((command) => command.name.trim());
    const commandErrors = names.map((command, position) => commandErrorOf(command, position, names, editor));
    const hasErrors = nameError !== "" || commandErrors.some(Boolean);
    const line = lineOf(step, name, names, hasErrors);
    const isReady = step !== "" && name !== "" && hasCommands(names) && !hasErrors;

    return { nameError, commandErrors, line, hasErrors, isReady };
}

/** The values the form posts to make the tool. */
export function toolValues(draft: ToolDraft): ToolValues {
    const commands = Object.fromEntries(draft.commands.map((command) => [command.name.trim(), command.program]));
    const probeArguments = draft.probe.trim().split(/\s+/).filter(Boolean);

    return {
        name: draft.name.trim(),
        contents: [],
        tool: { step: draft.step, commands, arguments: probeArguments },
    };
}

function hasCommands(names: string[]): boolean {
    return names.length > 0 && !names.includes("");
}

function commandErrorOf(command: string, position: number, names: string[], editor: ToolEditorData): string {
    if (editor.baseCommands.includes(command)) return translate("toolkits.frontend.tool.in_base", { name: command });
    if (command in editor.commandOwners) return translate("toolkits.frontend.tool.taken", { name: command });

    return names.indexOf(command) === position ? "" : translate("toolkits.frontend.tool.twice", { name: command });
}

function lineOf(step: string, name: string, names: string[], hasErrors: boolean): string {
    if (step === "") return translate("toolkits.frontend.tool.choose_step");
    if (name === "") return translate("toolkits.frontend.tool.name_needed");
    if (!hasCommands(names)) return translate("toolkits.frontend.tool.command_needed");

    return hasErrors
        ? translate("toolkits.frontend.tool.fix")
        : translate("toolkits.frontend.tool.gives", { commands: names.join(", ") });
}
