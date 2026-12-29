import { defineAsyncComponent, type Component } from "vue";
import LoadingSpace from "@components/feedback/LoadingSpace.vue";
import type { PageComponentData } from "@/generated/types/core";
import { domainOwnerOf } from "@shared/domainOwner";
import { translate } from "@shared/translate";

type ComponentModule = { default: Component };

// The components a page object may name: core's under resources/js, a domain's or a package's under
// its own resources/js.
const coreComponents = import.meta.glob<ComponentModule>([
    "../pages/**/*.vue",
    "../*/pages/**/*.vue",
    "../components/**/*.vue",
]);
const domainComponents = import.meta.glob<ComponentModule>([
    "../../../domain/*/resources/js/pages/**/*.vue",
    "../../../domain/*/resources/js/components/**/*.vue",
    "../../../domain/*/resources/js/exports/**/*.vue",
    "../../../domain/Core/*/resources/js/pages/**/*.vue",
    "../../../domain/Core/*/resources/js/components/**/*.vue",
    "../../../domain/Core/*/resources/js/exports/**/*.vue",
    "../../../vendor/*/*/resources/js/pages/**/*.vue",
    "../../../vendor/*/*/resources/js/components/**/*.vue",
    "../../../vendor/*/*/resources/js/exports/**/*.vue",
    "../../../vendor/*/*/domain/*/resources/js/pages/**/*.vue",
    "../../../vendor/*/*/domain/*/resources/js/components/**/*.vue",
    "../../../vendor/*/*/domain/*/resources/js/exports/**/*.vue",
    // Icons come with the page, through extensionIcons.
    "!../../../vendor/*/*/resources/js/exports/icons/*.vue",
    "!../../../vendor/*/*/domain/*/resources/js/exports/icons/*.vue",
]);

// Each component by its owner, none for core, and its path from the owner's resources/js folder.
const components = new Map(
    Object.entries({ ...coreComponents, ...domainComponents }).map(([file, load]) => [nameOf(file), load]),
);

// Each named component is made once, so a page that names the same one again after a reload keeps it mounted.
const madeComponents = new Map<string, Component>();

/** A page object named a component its owner does not hold. */
export class MissingPageComponent extends Error {
    static at(path: string): MissingPageComponent {
        return new MissingPageComponent(translate("core.frontend.page_components.missing", { path }));
    }
}

/** The component a page object names, by its owner and its path from the owner's resources/js folder. */
export function pageComponent(named: PageComponentData): Component {
    const name = `${named.owner ?? ""}/${named.path}`;
    const load = components.get(name);

    if (load === undefined) throw MissingPageComponent.at(name);

    const made =
        madeComponents.get(name) ?? defineAsyncComponent({ loader: load, loadingComponent: LoadingSpace, delay: 0 });
    madeComponents.set(name, made);

    return made;
}

/** The owner and the path of a component's file, as a page object names them. */
function nameOf(file: string): string {
    const path = file.replace(/^(?:.*\/resources\/js|\.\.)\//, "").replace(/\.vue$/, "");

    return `${domainOwnerOf(file)}/${path}`;
}
