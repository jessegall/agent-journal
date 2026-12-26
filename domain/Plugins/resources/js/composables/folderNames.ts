import { translate } from "@shared/translate";

/** The pattern that names the project itself, as the server knows it. */
const WHOLE_PROJECT = ".";

/** Whether the pattern stands for the whole project. */
export function isWholeProject(pattern: string): boolean {
    return pattern === WHOLE_PROJECT;
}

/** The pattern as it is written, or the words for the whole project. */
export function folderName(pattern: string): string {
    return isWholeProject(pattern) ? translate("plugins.frontend.plugin_folder_name.whole_project") : pattern;
}
