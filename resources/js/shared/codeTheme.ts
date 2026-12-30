import { router } from "@inertiajs/vue3";
import { onMounted, watch } from "vue";
import { update } from "@/routes/settings";
import { forgetStored, readStored } from "@shared/browserStorage";
import { COLOR_SCHEME_CHOICE, colorSchemes } from "@shared/colorSchemes";

/** The setting that holds the theme of all code. */
export const CODE_THEME_SETTING = "engine.code_theme";

/** The theme the journal has until another is chosen. */
const DEFAULT_THEME = "islands-dark";

/** The theme's own variables code takes, under the names it reads them by. */
const CODE_VARIABLES: Readonly<Record<string, string>> = {
    "--bg": "--scheme-code-bg",
    "--text": "--scheme-code-text",
    "--line": "--scheme-code-line",
    "--text-3": "--scheme-code-quiet",
    "--sel": "--scheme-code-sel",
};

// The theme the page is painted with.
let chosenTheme = DEFAULT_THEME;

/** Whether the theme is the one chosen now. */
export function isCodeThemeChosen(theme: string): boolean {
    return chosenTheme === theme;
}

/** The variables all code reads, of the theme; none for the journal's own colours. */
export function codeThemeVariables(theme: string): Record<string, string> {
    const variables = colorSchemes.find((scheme) => scheme.key === theme)?.variables ?? {};
    const kept = Object.entries(variables).flatMap(([name, value]): [string, string][] => {
        const renamed = CODE_VARIABLES[name] ?? (name.startsWith("--script-") ? name : null);

        return renamed === null ? [] : [[renamed, value]];
    });

    return Object.fromEntries(kept);
}

/** Saves the theme as the journal's setting, which every page and browser then shows. */
export function saveCodeTheme(theme: string): void {
    router.post(update.url(CODE_THEME_SETTING), { value: theme }, { preserveState: true, preserveScroll: true });
}

/**
 * Sets the chosen theme once on the root of the page, again whenever it changes, and saves a theme chosen in this
 * browser before it was a setting.
 */
export function useCodeTheme(theme: () => string | undefined): void {
    let painted: string[] = [];

    function paint(chosen: string | undefined): void {
        const root = document.documentElement;
        chosenTheme = chosen ?? DEFAULT_THEME;
        const variables = codeThemeVariables(chosenTheme);

        for (const name of painted) root.style.removeProperty(name);

        painted = Object.keys(variables);

        for (const [name, value] of Object.entries(variables)) root.style.setProperty(name, value);
    }

    function keepBrowserChoice(): void {
        const kept = readStored("local", COLOR_SCHEME_CHOICE);

        if (kept === null) return;

        forgetStored("local", COLOR_SCHEME_CHOICE);

        const isKnown = colorSchemes.some((scheme) => scheme.key === kept);

        if (isKnown && kept !== theme() && theme() === DEFAULT_THEME) saveCodeTheme(kept);
    }

    onMounted(keepBrowserChoice);
    watch(theme, paint, { immediate: true });
}
