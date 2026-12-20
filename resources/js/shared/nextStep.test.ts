import { beforeEach, describe, expect, it, vi } from "vitest";

const visit = vi.fn();
const open = vi.fn();
const close = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));
vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ open, close }) }));

const { goToStep, postToStep } = await import("./nextStep");

const DIALOG = { key: "projects.local-project-dialog", recordId: null, component: null };

describe("the next step", () => {
    beforeEach(() => vi.clearAllMocks());

    it("opens its dialog, visits its address, or closes the dialog when it names neither", () => {
        goToStep({ href: null, dialog: DIALOG }, { repository: "acme/api" });
        goToStep({ href: "/setup/local", dialog: null });
        goToStep({ href: null, dialog: null });

        expect(open).toHaveBeenCalledWith(DIALOG, { values: { repository: "acme/api" } });
        expect(visit).toHaveBeenCalledWith("/setup/local", { data: {} });
        expect(close).toHaveBeenCalledOnce();
    });

    it("is named by the form that goes on to it, which reads nothing else of the page for a dialog", () => {
        const post = vi.fn();
        let sent: unknown;
        const form = {
            transform: (change: (values: object) => unknown) => ((sent = change({ folder: "/code" })), { post }),
        };

        postToStep(form as never, "/connect", { href: null, dialog: DIALOG });

        expect(sent).toEqual({ folder: "/code", nextDialog: DIALOG.key });
        expect(post).toHaveBeenCalledWith(
            "/connect",
            expect.objectContaining({ only: ["errors"], preserveState: true }),
        );
    });
});
