import { defineAsyncComponent, type Component } from "vue";
import type { PageActionData, PageComponentData } from "@/generated/types/core";
import { translate } from "@shared/translate";

type ComponentModule = { default: Component };

// The components a page object may name: core's under resources/js, a domain's under its own resources/js.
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
]);

// Each named component is made once, so a page that names the same one again after a reload keeps it mounted.
const madeComponents = new Map<string, Component>();

/** A page object named a component its owner does not hold. */
export class MissingPageComponent extends Error {
    static at(path: string): MissingPageComponent {
        return new MissingPageComponent(translate("core.frontend.page_components.the_page_names_a", { path }));
    }
}

/** An action of a page opens a dialog its page object does not declare. */
export class UndeclaredDialog extends Error {
    static openedBy(action: PageActionData): UndeclaredDialog {
        return new UndeclaredDialog(
            translate("core.frontend.page_components.the_page_opens_a", { name: action.label }),
        );
    }
}

/** The component a page object names, by its owner and its path from the owner's resources/js folder. */
export function pageComponent(named: PageComponentData): Component {
    const path =
        named.owner === null ? `../${named.path}.vue` : `../../../domain/${named.owner}/resources/js/${named.path}.vue`;
    const load = (named.owner === null ? coreComponents : domainComponents)[path];

    if (load === undefined) throw MissingPageComponent.at(path);

    const made = madeComponents.get(path) ?? defineAsyncComponent(load);
    madeComponents.set(path, made);

    return made;
}
