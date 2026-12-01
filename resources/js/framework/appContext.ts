import { usePage } from "@inertiajs/vue3";
import type { ComputedRef } from "vue";
import { computed } from "vue";
import type {
    AccountItemData,
    DriverChoiceData,
    InstallationData,
    NavigationCountsData,
    NavigationData,
    ViewerData,
} from "@/types/generated";

/**
 * The app context every page receives, read from the page props as AppContextData types it: the installation, the
 * viewer, the drivers the journal has, the navigation and its counts (a signed-in viewer's alone, the counts arriving after the page) and the code
 * of the refusal the last form was answered with.
 */
export type AppContext = {
    installation: ComputedRef<InstallationData>;
    viewer: ComputedRef<ViewerData>;
    drivers: ComputedRef<DriverChoiceData[]>;
    driverLook: (driver: string) => DriverLook;
    driverLabel: (driver: string) => string;
    navigation: ComputedRef<NavigationData | undefined>;
    navigationCounts: ComputedRef<NavigationCountsData | undefined>;
    refusalCode: ComputedRef<string | undefined>;
    /** For the owner, the accounts a new agent may start on, each with its driver. */
    startAccounts: ComputedRef<AccountItemData[]>;
};

/**
 * How a recorded driver is shown: the driver of that key, or, for a key no driver has now, such as one removed since,
 * its recorded name.
 */
export type DriverLook = { type: "declared"; look: DriverChoiceData } | { type: "unknown"; label: string };

export function useAppContext(): AppContext {
    const page = usePage();

    return {
        installation: computed(() => page.props.installation),
        viewer: computed(() => page.props.viewer),
        drivers: computed(() => page.props.drivers),
        driverLook: (driver) => lookOf(page.props.drivers, driver),
        driverLabel: (driver) => labelOf(lookOf(page.props.drivers, driver)),
        navigation: computed(() => page.props.navigation),
        navigationCounts: computed(() => page.props.navigationCounts),
        refusalCode: computed(() => page.props.refusalCode),
        startAccounts: computed(() => page.props.startAccounts ?? []),
    };
}

/**
 * The driver a recorded key names.
 */
function lookOf(drivers: DriverChoiceData[], driver: string): DriverLook {
    const look = drivers.find((candidate) => candidate.key === driver);

    return look === undefined ? { type: "unknown", label: driver } : { type: "declared", look };
}

/**
 * The name a driver goes by on the page: its label, or the recorded key of a driver the journal no longer has.
 */
function labelOf(shown: DriverLook): string {
    return shown.type === "declared" ? shown.look.label : shown.label;
}
