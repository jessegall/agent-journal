import { onBeforeUnmount, onMounted, ref, toValue, watch, type MaybeRefOrGetter } from "vue";
import { translate } from "@shared/translate";

/**
 * A keyboard shortcut the help lists: the keys to press and what they do.
 */
export type Shortcut = { keys: string[]; does: string };

type Declared = { id: symbol; group: ShortcutGroup; shortcut: Shortcut };

/**
 * The places the help lists shortcuts under, in the order they show.
 */
const GROUPS = [
    translate("core.frontend.shared.shortcuts.this_page"),
    translate("core.frontend.use_shell_overlays.anywhere"),
    translate("core.frontend.shared.shortcuts.menus_and_lists"),
] as const;

export type ShortcutGroup = (typeof GROUPS)[number];

const declared = ref<Declared[]>([]);

/**
 * The shortcuts the help lists: those declared by a part that is mounted and has them on, once each, by group.
 */
export function listedShortcuts(): Shortcut[] {
    const seen = new Set<string>();

    return GROUPS.flatMap((group) => declared.value.filter((entry) => entry.group === group))
        .filter((entry) => {
            const identity = `${entry.shortcut.keys.join("+")} ${entry.shortcut.does}`;

            return !seen.has(identity) && seen.add(identity);
        })
        .map((entry) => entry.shortcut);
}

/**
 * Declares shortcuts where a component handles them. They are listed while it is mounted and `isOn` is true, and gone
 * after it unmounts.
 */
export function useShortcuts(
    group: ShortcutGroup,
    shortcuts: Shortcut[],
    isOn: MaybeRefOrGetter<boolean> = true,
): void {
    const ids = shortcuts.map(() => Symbol("shortcut"));

    function show(): void {
        hide();
        declared.value.push(...shortcuts.map((shortcut, at) => ({ id: ids[at], group, shortcut })));
    }

    function hide(): void {
        declared.value = declared.value.filter((entry) => !ids.includes(entry.id));
    }

    onMounted(() => {
        watch(
            () => toValue(isOn),
            (on) => (on ? show() : hide()),
            { immediate: true },
        );
    });
    onBeforeUnmount(hide);
}
