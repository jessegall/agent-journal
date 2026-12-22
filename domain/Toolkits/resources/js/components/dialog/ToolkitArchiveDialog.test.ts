// @vitest-environment happy-dom
import type { VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { closeOpenedDialog, mountDialogOnPage } from "@shared/testing/openedDialog";
import type { PageActionData } from "@generated/types/core";
import type { ArchiveVerificationData, ToolkitArchiveFormData } from "@generated/types/toolkits";

const post = vi.fn<(href: string, values: Record<string, unknown>) => void>();
const visit = vi.fn<(href: string, options: { method: string }) => void>();

vi.mock("@inertiajs/vue3", () => ({
    router: {
        visit: (href: string, options: { method: string }) => visit(href, options),
        on: () => () => undefined,
        reload: () => undefined,
        replaceProp: () => undefined,
    },
    useForm: (values: Record<string, unknown>) => ({
        post: (href: string) => post(href, values),
    }),
    usePage: () => ({ props: { errors: {} }, url: "/" }),
    useProp: () => ({ value: { value: null } }),
}));

const component = { owner: "Toolkits", path: "components/dialog/ToolkitArchiveDialog" };

const sha256 = "a".repeat(64);

const save: PageActionData = {
    label: "Save",
    icon: null,
    href: "/actions/import",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    adds: null,
    key: "/actions/import",
};

const checked: ArchiveVerificationData = {
    archive: {
        id: "01archive",
        actorId: "01actor",
        status: "checked",
        problem: null,
        name: "DuckDB",
        url: "https://releases.example/duckdb.zip",
        sha256,
        platform: "linux/arm64",
        programs: [{ member: "duckdb", command: "duckdb", arguments: "--version", sha256: "b".repeat(64) }],
        createdAt: "2026-12-18T09:00:00Z",
        updatedAt: "2026-12-18T09:00:00Z",
    },
    line: "duckdb can be saved.",
    save,
};

function archiveWith(verification: ArchiveVerificationData | undefined): ToolkitArchiveFormData {
    return {
        verificationHref: "/actions/check",
        platforms: ["linux/arm64", "linux/amd64"],
        platform: "linux/arm64",
        verification,
    };
}

describe("ToolkitArchiveDialog", () => {
    let dialog: VueWrapper;

    beforeEach(() => {
        post.mockClear();
        visit.mockClear();
    });
    afterEach(() => closeOpenedDialog(dialog));

    const find = (selector: string) => document.body.querySelector<HTMLElement>(selector);
    const button = (selector: string) => find(selector) as HTMLButtonElement;

    async function open(verification: ArchiveVerificationData | undefined): Promise<void> {
        dialog = await mountDialogOnPage(component, { archive: archiveWith(verification) });
    }

    async function fill(selector: string, text: string): Promise<void> {
        const input = find(`${selector} input`) ?? find(`input${selector}`);

        (input as HTMLInputElement).value = text;
        input?.dispatchEvent(new Event("input"));
        await dialog.vm.$nextTick();
    }

    it("sends what is filled in to be checked, a pasted digest without its prefix", async () => {
        await open(undefined);

        expect(button("[data-archive-verification]").disabled).toBe(true);

        await fill("[data-archive-name]", " DuckDB ");
        await fill("[data-archive-url]", checked.archive.url);
        await fill("[data-archive-sha256]", `sha256:${sha256}`);
        await fill('[data-entry-column="member"]', "duckdb");
        await fill('[data-entry-column="command"]', "duckdb");
        button("[data-archive-verification]").click();

        expect(post).toHaveBeenCalledWith("/actions/check", {
            name: "DuckDB",
            url: checked.archive.url,
            sha256,
            platform: "linux/arm64",
            programs: [{ member: "duckdb", command: "duckdb", arguments: "--version" }],
        });
    });

    it("saves what was checked", async () => {
        await open(checked);

        button("[data-archive-save]").click();

        expect(visit).toHaveBeenCalledWith("/actions/import", expect.objectContaining({ method: "post" }));
    });

    it("saves nothing once something changed after the check", async () => {
        await open(checked);
        await fill('[data-entry-column="command"]', "duck");

        expect(button("[data-archive-save]").disabled).toBe(true);
        expect(find("[data-archive-result]")).toBeNull();
    });

    it("shows why an archive is refused", async () => {
        await open({
            ...checked,
            archive: { ...checked.archive, status: "refused" },
            line: "duckdb is not in the archive.",
        });

        expect(find("[data-archive-result]")?.textContent).toContain("duckdb is not in the archive.");
        expect(button("[data-archive-save]").disabled).toBe(true);
    });
});
