import { defineComponent, h, shallowRef, type Component, type ShallowRef } from "vue";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { providePanelListPlace } from "@shared/panelListPlace";
import type { ViewOption } from "@shared/useViewOption";

/** The panel the hosted tab is open in, with the view options it shows in the panel's menu. */
const hosted: { options: ShallowRef<ViewOption[]> } = { options: shallowRef<ViewOption[]>([]) };

/** The component as a tab open in a panel, whose view options a test reads with panelViewOptions. */
export function panelHosted(inner: Component): Component {
    return defineComponent({
        inheritAttrs: false,
        setup: (_props, { attrs, slots }) => {
            hosted.options = providePanelViewOptions();
            providePanelListPlace(() => ({ name: "list", address: "/list", valueName: (value) => value }));

            return () => h(inner, attrs, slots);
        },
    });
}

/** The view options the hosted tab shows in its panel's menu. */
export function panelViewOptions(): ViewOption[] {
    return hosted.options.value;
}

/** Chooses the choice of that key in whichever of the hosted tab's view options offers it. */
export function choosePanelView(key: string): void {
    for (const option of panelViewOptions()) option.choose(key);
}
