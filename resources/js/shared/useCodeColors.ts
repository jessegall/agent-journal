import { computed, nextTick, onMounted, watch, type Ref } from "vue";
import { colorCode } from "@shared/codeColors";
import { COLOR_SCHEME_CHOICE, colorSchemes } from "@shared/colorSchemes";
import { useStoredChoice } from "@shared/useStoredChoice";

/** The colour schemes as choices of a menu. */
export const COLOR_SCHEME_CHOICES = colorSchemes.map((scheme) => ({ value: scheme.key, label: scheme.label }));

/** The scheme's own variables the code of a text takes, under the names its blocks read. */
const CODE_VARIABLES: Readonly<Record<string, string>> = { "--bg": "--scheme-code-bg", "--text": "--scheme-code-text" };

function codeVariablesOf(variables: Record<string, string>): Record<string, string> {
    const kept = Object.entries(variables).flatMap(([name, value]): [string, string][] => {
        const renamed = CODE_VARIABLES[name] ?? (name.startsWith("--script-") ? name : null);

        return renamed === null ? [] : [[renamed, value]];
    });

    return Object.fromEntries(kept);
}

/**
 * Gives the code within the element the colour scheme chosen for all code, as variables its blocks read; gives the
 * chosen scheme to offer as a menu.
 */
export function useCodeScheme(root: () => HTMLElement | null): Ref<string> {
    const schemeKey = useStoredChoice(
        COLOR_SCHEME_CHOICE,
        colorSchemes.map((scheme) => scheme.key),
    );
    const variables = computed(() =>
        codeVariablesOf(colorSchemes.find((s) => s.key === schemeKey.value)?.variables ?? {}),
    );
    let painted: string[] = [];

    function paint(): void {
        const element = root();

        if (element === null) return;

        for (const name of painted) element.style.removeProperty(name);

        painted = Object.keys(variables.value);
        element.toggleAttribute("data-code-scheme", painted.length > 0);

        for (const [name, value] of Object.entries(variables.value)) element.style.setProperty(name, value);
    }

    onMounted(paint);
    watch(variables, paint);

    return schemeKey;
}

/**
 * Colours the code blocks within the element by the language each names, and again whenever the source of its text
 * changes.
 */
export function useCodeColoring(root: () => HTMLElement | null, source: () => unknown): void {
    function color(): void {
        const element = root();

        if (element !== null) void colorCode(element);
    }

    function colorAgain(): void {
        root()
            ?.querySelectorAll("code[data-colored]")
            .forEach((code) => code.removeAttribute("data-colored"));

        color();
    }

    onMounted(color);
    watch(source, () => nextTick(colorAgain));
}
