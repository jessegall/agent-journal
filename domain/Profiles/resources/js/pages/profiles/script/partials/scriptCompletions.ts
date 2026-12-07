import type { Completion, CompletionContext } from "@codemirror/autocomplete";
import type { ProfileScriptData } from "@generated/types/profiles";
import { scriptCompletion, type ScriptVocabulary } from "@domain/scripts/exports/language";

type Language = ProfileScriptData["language"];
type Documentation = { section: string; detail: string; form: string };

export function scriptCompletions(
    context: CompletionContext,
    language: Language,
    vocabulary: ScriptVocabulary,
    texts: Record<string, string>,
) {
    const result = scriptCompletion(vocabulary)(context);
    if (result === null) return null;

    const line = context.state.doc.lineAt(context.pos);
    const before = line.text.slice(0, context.pos - line.from).trimStart();
    const isTrigger = /^ON\s+\w*$/.test(before);
    const objectName = /(\w+)\.\w*$/.exec(before)?.[1];
    const object = language.objects.find(({ key }) => key === objectName);
    const options = result.options.map((option) => {
        const keyword = language.keywords.find(({ token }) => token === option.label);
        const description = { section: texts.completionObjects, detail: "", form: option.label };

        if (isTrigger) {
            description.section = texts.completionHooks;
            description.detail = option.label === "STOP" ? texts.completionStop : texts.completionHook;
            description.form = `ON ${option.label}`;
        } else if (option.type === "type") {
            description.section = texts.completionEvents;
            description.detail = texts.completionEvent;
            description.form = `ON EVENT ${option.label}`;
        } else if (option.type === "property") {
            description.section = texts.completionMembers;
            if (object) {
                description.form = `${object.key}.${option.label}`;
                description.detail = `${texts.completionMember} · ${object.members[option.label]}`;
            }
        } else if (keyword) {
            description.section = texts.completionKeywords;
            description.detail = keyword.documentation;
            description.form = keyword.form;
        } else if (option.type === "function") {
            description.section = texts.completionCommands;
        }

        return describe(option, description, texts.completionKeys);
    });

    if (isTrigger) {
        for (const event of Object.keys(language.events)) {
            options.push(describe(
                { label: event, apply: `EVENT ${event}`, type: "type" },
                { section: texts.completionEvents, detail: texts.completionEvent, form: `ON EVENT ${event}` },
                texts.completionKeys,
            ));
        }
    }

    return { ...result, options };
}

function describe(option: Completion, documentation: Documentation, shortcuts: string): Completion {
    return {
        ...option,
        section: documentation.section,
        info: () => {
            const panel = document.createElement("div");
            panel.className = "cm-script-completion";
            const title = document.createElement("strong");
            title.textContent = option.label;
            const detail = document.createElement("p");
            detail.textContent = documentation.detail;
            const form = document.createElement("code");
            form.textContent = documentation.form;
            const hint = document.createElement("small");
            hint.textContent = shortcuts;
            panel.append(title, detail, form, hint);
            return panel;
        },
    };
}
