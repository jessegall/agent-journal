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

/** A new tool as the form posts it. */
export type ToolValues = {
    name: string;
    contents: string[];
    tool: { step: string; commands: Record<string, string>; arguments: string[] };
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
