import { usePage } from "@inertiajs/vue3";
import type { ComputedRef } from "vue";
import { computed } from "vue";
import type { InstallationData, NavigationData, ViewerData } from "@/generated/types/all";

/**
 * The app context every page receives, read from the page props as AppContextData types it: the installation, the
 * viewer and the navigation.
 */
export type AppContext = {
    installation: ComputedRef<InstallationData>;
    viewer: ComputedRef<ViewerData>;
    navigation: ComputedRef<NavigationData | undefined>;
};

export function useAppContext(): AppContext {
    const page = usePage();

    return {
        installation: computed(() => page.props.installation),
        viewer: computed(() => page.props.viewer),
        navigation: computed(() => page.props.navigation),
    };
}
