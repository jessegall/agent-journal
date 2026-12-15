import { defineComponent, h, type Component } from "vue";
import { provideRecordNavigation, type RecordNavigation } from "@components/reader/recordNavigation";

/** The component inside a list page that offers where Back and Close lead, given the props and slots of the component. */
export function navigated(inner: Component, navigation: RecordNavigation): Component {
    return defineComponent({
        inheritAttrs: false,
        setup: (_props, { attrs, slots }) => {
            provideRecordNavigation(() => navigation);

            return () => h(inner, attrs, slots);
        },
    });
}
