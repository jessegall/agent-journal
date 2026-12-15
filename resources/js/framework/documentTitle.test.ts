import { describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import { useDocumentTitle } from "./documentTitle";

const page = reactive({
    props: {
        installation: {
            name: "Journal",
            version: "6",
            versionLabel: "Version 6",
            host: "journal.example.com",
            isHosted: true,
            isDevelopment: false,
        },
        viewer: { type: "guest", canShare: false },
        drivers: [],
    },
});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));

describe("the browser tab's title", () => {
    it("names the page and the journal as its settings call it, and follows a new name", () => {
        const withPage = useDocumentTitle(() => "Settings");
        const alone = useDocumentTitle(() => null);

        page.props.installation.name = "Night Journal";

        expect([withPage.value, alone.value]).toEqual(["Settings - Night Journal", "Night Journal"]);
    });
});
