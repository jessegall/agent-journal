import type { DefineComponent } from "vue";
import { pageTable } from "@/framework/pageTable";

/**
 * Every page is a controller's page object drawn by a Vue file under a pages folder, core's, a domain's or a
 * package's, found by its path under that folder.
 */
const pages = pageTable({
    ...import.meta.glob<{ default: DefineComponent }>("../pages/**/*.vue"),
    ...import.meta.glob<{ default: DefineComponent }>("../*/pages/**/*.vue"),
    ...import.meta.glob<{ default: DefineComponent }>("../../../domain/*/resources/js/pages/**/*.vue"),
    ...import.meta.glob<{ default: DefineComponent }>("../../../domain/Core/*/resources/js/pages/**/*.vue"),
    ...import.meta.glob<{ default: DefineComponent }>("../../../vendor/*/*/resources/js/pages/**/*.vue"),
    ...import.meta.glob<{ default: DefineComponent }>("../../../vendor/*/*/domain/*/resources/js/pages/**/*.vue"),
});

/**
 * The component that draws the page of the name.
 */
export async function resolvePage(name: string): Promise<DefineComponent> {
    return (await pages[name]()).default;
}
