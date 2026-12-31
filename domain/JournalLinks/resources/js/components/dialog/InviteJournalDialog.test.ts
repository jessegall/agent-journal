// @vitest-environment happy-dom
import type { VueWrapper } from "@vue/test-utils";
import { flushPromises } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { closeOpenedDialog, mountOpenedDialog } from "@shared/testing/openedDialog";
import type { SubmittedForm } from "@shared/testing/inertiaForms";
import { resetInertiaPage } from "@shared/testing/inertiaPage";
import type { InviteJournalContentData, MadeInviteData } from "@generated/types/journallinks";
import InviteJournalDialog from "./InviteJournalDialog.vue";
import { translate } from "@shared/translate";

const submitted: SubmittedForm[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => {
    const { standInInertia } = await import("@shared/testing/inertiaPage");
    const { standInForm } = await import("@shared/testing/inertiaForms");

    return standInInertia({ useForm: standInForm(submitted) });
});

const TOMORROW = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

const content: InviteJournalContentData = {
    title: "Invite a journal",
    address: "https://journal.example",
    isPublic: true,
    invites: [
        {
            id: "01invite",
            label: "Release planning",
            expiresAt: TOMORROW,
            closed: null,
            withdrawHref: "/withdraw/01invite",
        },
    ],
    settingsHref: null,
    label: null,
};

const made: MadeInviteData = {
    id: "01made",
    label: "Website",
    link: "https://journal.example/journal-invites/secret",
    expiresAt: TOMORROW,
    isTemporary: false,
    withdrawHref: "/withdraw/01made",
};

let view: VueWrapper;

function button(text: string): HTMLButtonElement {
    const all = [...document.body.querySelectorAll<HTMLButtonElement>("button")];

    return all.find((found) => found.textContent?.trim() === text)!;
}

async function write(label: string): Promise<void> {
    const field = document.body.querySelector<HTMLInputElement>("[data-invite-journal] input, input")!;

    field.value = label;
    field.dispatchEvent(new Event("input"));
    await flushPromises();
}

describe("inviting a journal", () => {
    beforeEach(() => {
        submitted.length = 0;
        resetInertiaPage();
    });

    afterEach(() => closeOpenedDialog(view));

    it("makes an invite with the name of the chat and shows its link", async () => {
        view = await mountOpenedDialog(InviteJournalDialog, content);

        expect(button(translate("journal-links.frontend.invite.send")).disabled).toBe(true);

        await write("Website");
        button(translate("journal-links.frontend.invite.send")).click();

        expect(submitted[0].url).toBe("/journal-invites");

        submitted[0].options.onSuccess!({ flash: { madeJournalInvite: made } });
        await flushPromises();

        const link = document.body.querySelector<HTMLInputElement>("input")!;

        expect(link.value).toBe(made.link);
        expect(document.body.textContent).toContain("Shown once · Single use · Until tomorrow");
    });

    it("takes back an invite that is still open", async () => {
        view = await mountOpenedDialog(InviteJournalDialog, content);

        expect(document.body.textContent).toContain("Release planning");

        button("Withdraw").click();

        expect(submitted[0].url).toBe("/withdraw/01invite");
    });

    it("offers no invite while nobody outside can reach the journal", async () => {
        view = await mountOpenedDialog(InviteJournalDialog, {
            ...content,
            address: "http://localhost",
            isPublic: false,
            invites: [],
        });

        expect(document.body.textContent).toContain(translate("journal-links.frontend.invite.unreachable"));
        expect(document.body.textContent).toContain("http://localhost");
        expect(button(translate("journal-links.frontend.invite.send"))).toBeUndefined();
    });

    it("leads an owner to the settings of the tunnel", async () => {
        view = await mountOpenedDialog(InviteJournalDialog, {
            ...content,
            isPublic: false,
            invites: [],
            settingsHref: "/settings/tunnels",
        });

        const link = document.body.querySelector<HTMLAnchorElement>("[data-set-up-tunnel]")!;

        expect(link.getAttribute("href")).toBe("/settings/tunnels");
        expect(link.textContent?.trim()).toBe(translate("journal-links.frontend.invite.tunnel"));
    });

    it("warns at a link that breaks when the tunnel restarts", async () => {
        view = await mountOpenedDialog(InviteJournalDialog, content);

        await write("Website");
        button(translate("journal-links.frontend.invite.send")).click();

        submitted[0].options.onSuccess!({ flash: { madeJournalInvite: { ...made, isTemporary: true } } });
        await flushPromises();

        expect(document.body.querySelector("[data-invite-breaks]")?.textContent).toContain(
            "Stops working when the tunnel restarts",
        );
    });
});
