// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const goToStep = vi.fn();
const postToStep = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: {}, url: "/" }),
    useForm: (values: Record<string, string>) => ({ ...values, processing: false }),
}));
vi.mock("@shared/nextStep", () => ({ goToStep, postToStep }));
vi.mock("@shared/useDialog", () => ({ useDialog: () => ({ close: vi.fn() }) }));

const { default: CodeCards } = await import("./CodeCards.vue");

const github = { choice: "github", icon: "github", title: "GitHub", line: "", href: null, dialog: { key: "github" } };
const empty = { choice: "new", icon: "project", title: "Empty project", line: "", href: null, dialog: null };

describe("CodeCards", () => {
    it("goes to the step of a card, and makes the project at once for a card without one", async () => {
        const view = mount(CodeCards, {
            props: {
                options: [github, empty] as never,
                label: "Where is your code?",
                createHref: "/new",
                createdStep: { href: "/projects", dialog: null },
                emptyProjectName: "New project",
            },
        });

        await view.find('[data-setup-option="github"]').trigger("click");
        await view.find('[data-setup-option="new"]').trigger("click");

        expect(goToStep).toHaveBeenCalledExactlyOnceWith(github);
        expect(postToStep).toHaveBeenCalledOnce();
        expect(postToStep.mock.calls[0][0].name).toBe("New project");
    });
});
