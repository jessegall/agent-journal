import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { AppContextData } from "@/generated/types/all";
import { useAppContext } from "./appContext";

// The page's props as Inertia changes them between visits, which the generated read-only shape does not allow.
type ChangingProps<T> = { -readonly [Key in keyof T]: T[Key] };

const page = reactive<{
    flash: Record<string, unknown>;
    props: ChangingProps<AppContextData>;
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
            codeTheme: "journal",
        },
        viewer: { type: "member", id: "user-2", name: "Ada", canShare: false },
        shell,
        navigation: { items: [], groups: [], places: [] },
        navigationCurrent: ["tasks"],
        navigationRows: {},
        navigationCounts: {},
        system: { version: "012345678", isUpdating: false },
        updateBar: null,
        health: null,
    },
});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

describe("the app context", () => {
    it("reads the props of the page", () => {
        const context = useAppContext();

        expect(context.installation.value.version).toBe("012345678");
        expect(context.viewer.value.type).toBe("member");
        expect(context.navigationCurrent.value).toEqual(["tasks"]);
    });

    it("follows the page props when they change", () => {
        const context = useAppContext();

        page.props.viewer = { type: "owner", id: "user-1", name: "Owner", canShare: true };
        page.props.installation = {
            name: "Renamed journal",
            version: "012345678",
            versionLabel: "Version 012345678",
            host: "journal.example.com",
            isHosted: true,
            isDevelopment: false,
            codeTheme: "journal",
        };
        page.props.navigation = { items: [], groups: [], places: [] };
        page.props.navigationCurrent = ["settings"];
        page.props.system = { version: "0123456", isUpdating: true };

        expect(context.viewer.value.id).toBe("user-1");
        expect(context.installation.value.name).toBe("Renamed journal");
        expect(context.navigation.value.items).toEqual([]);
        expect(context.navigationCurrent.value).toEqual(["settings"]);
        expect(context.system.value.isUpdating).toBe(true);
    });
});
