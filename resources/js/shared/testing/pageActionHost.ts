import { defineComponent, h, type Component } from "vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";

/** The component inside the host every page of the shell has, given the props and slots of the component. */
export function hosted(inner: Component): Component {
    return defineComponent({
        inheritAttrs: false,
        setup:
            (_props, { attrs, slots }) =>
            () =>
                h(PageActionHost, null, { default: () => h(inner, attrs, slots) }),
    });
}
