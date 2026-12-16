import { nextTick } from "vue";
import type { ComponentPublicInstance, Ref } from "vue";

/**
 * Whether the focus moved out of the element the event's listener sits on, to somewhere outside it.
 */
export function isFocusLeaving(event: FocusEvent): boolean {
    return !(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null);
}

/**
 * Focuses a component's own element once the change just made has rendered, such as the button a confirmation shows.
 */
export async function focusAfterRender(component: Ref<ComponentPublicInstance | null | undefined>): Promise<void> {
    await nextTick();
    (component.value?.$el as HTMLElement | undefined)?.focus();
}
