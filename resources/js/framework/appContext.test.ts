import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { AppContextData, InstallationData, NavigationData, ViewerData } from "@/generated/types/all";
import { useAppContext } from "./appContext";

// The page's props as Inertia changes them between visits, which the generated read-only shape does not allow.
type ChangingProps<T> = { -readonly [Key in keyof T]: T[Key] };

const page = reactive<{
    flash: Record<string, unknown>;
    props: ChangingProps<Omit<AppContextData, "navigation" | "navigationCurrent" | "searchResults">> & {
        installation: InstallationData;
        viewer: ViewerData;
        navigation?: NavigationData;
        navigationCurrent?: string[];
    };
}>({
    flash: {},
    props: {
        installation: {
            name: "Journal",
            version: "012345678",
            versionLabel: "Version 012345678",
            host: "journal.example.com",
            isHosted: true,
            isDevelopment: false,
        },
        viewer: { type: "guest", id: "", name: "", canShare: false },
        drivers: [],
        startAccounts: [],
        updateBar: null,
    },
});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

describe("the app context", () => {
    it("reads a guest, who has no navigation", () => {
        const context = useAppContext();

        expect(context.installation.value.version).toBe("012345678");
        expect(context.viewer.value.type).toBe("guest");
        expect(context.navigation.value).toBeUndefined();
    });

    it("follows the page props when the viewer signs in", () => {
        const context = useAppContext();

        page.props.viewer = { type: "owner", id: "user-1", name: "Owner", canShare: true };
        page.props.installation = {
            name: "Renamed journal",
            version: "012345678",
            versionLabel: "Version 012345678",
            host: "journal.example.com",
            isHosted: true,
            isDevelopment: false,
        };
        page.props.navigation = { items: [], groups: [] };
        page.props.navigationCurrent = ["settings"];
        page.props.system = { version: "0123456", isUpdating: true };

        expect(context.viewer.value.id).toBe("user-1");
        expect(context.installation.value.name).toBe("Renamed journal");
        expect(context.navigation.value?.items).toEqual([]);
        expect(context.navigationCurrent.value).toEqual(["settings"]);
        expect(context.system.value?.isUpdating).toBe(true);
    });
});
