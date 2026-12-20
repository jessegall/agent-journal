import { translate } from "@shared/translate";

/** Two files of different owners draw the page of one name. */
export class DuplicatePageName extends Error {
    static of(name: string, first: string, second: string): DuplicatePageName {
        return new DuplicatePageName(
            translate("core.frontend.framework.page_table.the_page_is_drawn", { name, first, second }),
        );
    }
}

/** The pages by the name a controller gives them, which is a file's path under its pages folder; partials are no pages. */
export function pageTable<Load>(files: Record<string, Load>): Record<string, Load> {
    const table: Record<string, Load> = {};
    const sources: Record<string, string> = {};

    for (const [file, load] of Object.entries(files)) {
        if (file.includes("/partials/")) continue;

        const name = file.replace(/^.*?\/pages\//, "").replace(/\.vue$/, "");
        const first = sources[name];

        if (first !== undefined) throw DuplicatePageName.of(name, first, file);

        table[name] = load;
        sources[name] = file;
    }

    return table;
}
