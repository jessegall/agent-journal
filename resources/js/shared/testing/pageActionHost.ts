import { defineComponent, h, type Component } from "vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import { provideMenuHost } from "@shared/useContextMenu";

/** The component inside the hosts every page of the shell has, given the props and slots of the component. */
export function hosted(inner: Component): Component {
    return defineComponent({
        inheritAttrs: false,
        setup: (_props, { attrs, slots }) => {
            provideMenuHost();

            return () => h(PageActionHost, null, { default: () => h(inner, attrs, slots) });
        },
    });
}

/** The component under the shell's menu host alone, given the props and slots of the component. */
export function menuHosted(inner: Component): Component {
    return defineComponent({
        inheritAttrs: false,
        setup: (_props, { attrs, slots }) => {
            provideMenuHost();

            return () => h(inner, attrs, slots);
        },
    });
}
