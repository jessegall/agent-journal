import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import type { ShellData, ViewerData } from "@/generated/types/all";

/**
 * Who is signed in, as the shell shows it: the name, or the role of one without a name, and the first letters of it.
 */
export function useViewer() {
    const page = usePage<{ viewer: ViewerData; shell?: ShellData }>();
    const isGuest = computed(() => page.props.viewer.type === "guest");
    const roleLabel = computed(() => {
        const label = page.props.viewer.type === "owner" ? "ownerLabel" : "memberLabel";

        return page.props.shell?.[label] ?? "";
    });
    const name = computed(() => page.props.viewer.name?.trim() || roleLabel.value);
    const initials = computed(() => initialsOf(name.value));

    return { isGuest, name, roleLabel, initials };
}

function initialsOf(name: string): string {
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0))
        .join("")
        .toUpperCase();
}
