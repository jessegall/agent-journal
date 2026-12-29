import { usePage } from "@inertiajs/vue3";
import type { ComputedRef } from "vue";
import { computed } from "vue";
import type { AppContextData, InstallationData, NavigationData, SystemData, ViewerData } from "@/generated/types/all";

/**
 * The app context every page receives, read from the page props as AppContextData types it: the installation, the
 * viewer, the navigation with the entries the page stands under, and the journal's own state.
 */
export type AppContext = {
    installation: ComputedRef<InstallationData>;
    viewer: ComputedRef<ViewerData>;
    navigation: ComputedRef<NavigationData>;
    navigationCurrent: ComputedRef<string[]>;
    navigationRows: ComputedRef<AppContextData["navigationRows"]>;
    navigationCounts: ComputedRef<AppContextData["navigationCounts"]>;
    system: ComputedRef<SystemData>;
};

export function useAppContext(): AppContext {
    const page = usePage();

    return {
        installation: computed(() => page.props.installation),
        viewer: computed(() => page.props.viewer),
        navigation: computed(() => page.props.navigation),
        navigationCurrent: computed(() => page.props.navigationCurrent),
        navigationRows: computed(() => page.props.navigationRows),
        navigationCounts: computed(() => page.props.navigationCounts),
        system: computed(() => page.props.system),
    };
}
