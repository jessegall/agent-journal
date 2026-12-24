// @vitest-environment happy-dom
import type { VueWrapper } from "@vue/test-utils";
import { flushPromises } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { closeOpenedDialog, mountOpenedDialog } from "@shared/testing/openedDialog";
import type { SubmitOptions } from "@shared/testing/inertiaForms";
import { resetInertiaPage } from "@shared/testing/inertiaPage";
import JoinJournalDialog from "./JoinJournalDialog.vue";

type Post = { url: string; link: string; options: SubmitOptions; refuse: (message: string) => void };

const posts: Post[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => {
    const { reactive } = await import("vue");
    const { standInInertia } = await import("@shared/testing/inertiaPage");

    function useForm(values: { link: string }) {
        const form = reactive({
            ...values,
            errors: {} as Record<string, string>,
            hasErrors: false,
            processing: false,
            dontRemember: () => form,
            cancel: () => undefined,
            clearErrors: () => {
                form.errors = {};
                form.hasErrors = false;
            },
            post: (url: string, options: SubmitOptions) => {
                const refuse = (message: string) => {
                    form.errors = { link: message };
                    form.hasErrors = true;
                    options.onError?.(form.errors);
                };

                posts.push({ url, link: form.link, options, refuse });
            },
        });

        return form;
    }

    return standInInertia({ useForm });
});

const LINK = "https://journal.example/journal-invites/secret";
const UNTIL = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

let view: VueWrapper;

function join(): HTMLButtonElement {
    return document.body.querySelector<HTMLButtonElement>("[data-join-send]")!;
}

async function paste(link: string): Promise<void> {
    const field = document.body.querySelector<HTMLInputElement>("[data-join-link]")!;

    field.value = link;
    field.dispatchEvent(new Event("input"));
    await vi.advanceTimersByTimeAsync(400);
}

describe("joining a journal", () => {
    beforeEach(async () => {
        vi.useFakeTimers();
        posts.length = 0;
        resetInertiaPage();
        view = await mountOpenedDialog(JoinJournalDialog, { title: "Join a journal" });
    });

    afterEach(() => {
        closeOpenedDialog(view);
        vi.useRealTimers();
    });

    it("shows whose journal a pasted link is of before you join", async () => {
        expect(join().disabled).toBe(true);

        await paste(LINK);

        expect(posts.map(({ url, link }) => [url, link])).toEqual([["/journal-links/preview", LINK]]);

        posts[0].options.onSuccess!({
            flash: { readJournalInvite: { journal: "Journal of Sam", label: "Website", until: UNTIL } },
        });
        await flushPromises();

        expect(document.body.textContent).toContain("Journal of Sam");
        expect(document.body.textContent).toContain("Website · Until tomorrow");

        join().click();

        expect(posts[1].url).toBe("/journal-links");
        expect(posts[1].link).toBe(LINK);
    });

    it("says beside the link why it opens nothing, until another one is pasted", async () => {
        await paste(LINK);
        posts[0].refuse("Expired");
        await flushPromises();

        expect(document.body.textContent).toContain("Expired");
        expect(join().disabled).toBe(true);

        await paste(`${LINK}2`);

        expect(document.body.textContent).not.toContain("Expired");
    });
});
