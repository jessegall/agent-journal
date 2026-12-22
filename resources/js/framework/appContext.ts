import { usePage } from "@inertiajs/vue3";
import type { ComputedRef } from "vue";
import { computed } from "vue";
import type { InstallationData, NavigationData, SystemData, ViewerData } from "@/generated/types/all";

/**
 * The app context every page receives, read from the page props as AppContextData types it: the installation, the
 * viewer, the navigation with the entries the page stands under, and the journal's own state.
 */
export type AppContext = {
    installation: ComputedRef<InstallationData>;
    viewer: ComputedRef<ViewerData>;
    navigation: ComputedRef<NavigationData | undefined>;
    navigationCurrent: ComputedRef<string[] | undefined>;
    system: ComputedRef<SystemData | undefined>;
};

export function useAppContext(): AppContext {
    const page = usePage();

    return {
        installation: computed(() => page.props.installation),
        viewer: computed(() => page.props.viewer),
        navigation: computed(() => page.props.navigation),
        navigationCurrent: computed(() => page.props.navigationCurrent),
        system: computed(() => page.props.system),
    };
}
