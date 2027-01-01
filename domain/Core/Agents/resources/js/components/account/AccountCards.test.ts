// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import AccountCards from "./AccountCards.vue";

vi.mock("@shared/translate", () => ({ translate: (key: string) => key }));

it("chooses a program at a press", async () => {
    const mark = { label: "Codex", icon: "codex" };
    const cards = mount(AccountCards, {
        props: {
            dialog: { providerLabel: "Program", providers: [{ value: "codex", mark, company: "OpenAI" }] } as never,
        },
    });

    await cards.get("button").trigger("click");

    expect(cards.emitted("choose")).toEqual([["codex"]]);
});
