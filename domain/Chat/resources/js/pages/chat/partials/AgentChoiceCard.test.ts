// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

function account(id: string, label: string, extra: Record<string, unknown>) {
    return {
        id,
        label,
        isDefault: false,
        unavailableReason: null,
        unavailableSentence: null,
        expiresAt: null,
        signInRevision: 1,
        isStartDefault: false,
        startModel: "",
        startEffort: "",
        ...extra,
    };
}

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    usePage: () => ({
        url: "/",
        props: {
            viewer: { id: "user-card" },
            drivers: [
                {
                    family: "claude-code",
                    accountsDriver: "claude-code",
                    label: "Claude Code",
                    models: ["sonnet", "opus"],
                    efforts: ["low", "medium", "high"],
                    defaultEffort: "medium",
                },
                {
                    family: "kept-claude-code",
                    accountsDriver: "claude-code",
                    label: "Claude Code, kept running",
                    models: ["sonnet", "opus"],
                    efforts: ["low", "medium", "high"],
                    defaultEffort: "medium",
                },
                {
                    family: "codex",
                    accountsDriver: "codex",
                    label: "Codex",
                    models: ["gpt-5"],
                    efforts: ["medium"],
                    defaultEffort: "medium",
                },
            ],
            startAccounts: [
                {
                    driver: "claude-code",
                    defaultModel: "sonnet",
                    preferredDriver: null,
                    accounts: [
                        account("acc-1", "Work (Max)", { isDefault: true }),
                        account("acc-2", "Home (Pro)", {
                            isStartDefault: true,
                            startModel: "opus",
                            startEffort: "high",
                        }),
                    ],
                },
                { driver: "codex", defaultModel: "gpt-5", preferredDriver: null, accounts: [] },
            ],
        },
    }),
}));
vi.mock("@shared/sessionStarts", () => ({ accountsPage: { url: () => "/accounts" } }));

const { useStartDriverChoice } = await import("../../../composables/useStartDriverChoice");
const { default: AgentChoiceCard } = await import("./AgentChoiceCard.vue");

/** The card over a start choice with no draft, as New chat opens it. */
function card() {
    const choice = { value: null as ReturnType<typeof useStartDriverChoice> | null };
    const view = mount(
        defineComponent({
            setup() {
                const made = useStartDriverChoice(() => null);
                choice.value = made;

                return () => h(AgentChoiceCard, { choice: made, disabled: false });
            },
        }),
        { attachTo: document.body },
    );

    return { view, choice: choice.value! };
}

async function openList(view: ReturnType<typeof card>["view"]): Promise<void> {
    await view.get("[data-agent-card]").trigger("click");
    await flushPromises();
}

describe("the Agent card", () => {
    beforeEach(() => {
        document.body.innerHTML = "";
    });

    it("shows the default account with its own model and effort, and Default", () => {
        const { view } = card();

        expect(view.get("[data-agent-card]").text()).toContain("Home (Pro)");
        expect(view.get("[data-agent-settings]").text()).toBe("opus · high");
        expect(view.find("[data-agent-default]").exists()).toBe(true);
    });

    it("lists the signed-in accounts with their driver, the default marked and the chosen one ticked", async () => {
        const { view } = card();
        await openList(view);

        const rows = view.findAll("[data-agent-account]");
        expect(rows.map((row) => row.text())).toEqual(["Work (Max)Claude Code", "Home (Pro)Claude Code · default"]);
        expect(view.get('[data-agent-account="acc-2"]').find("svg").exists()).toBe(true);
    });

    it("applies the chosen account's own model and effort, else its driver's", async () => {
        const { view, choice } = card();
        await openList(view);

        await view.get('[data-agent-account="acc-1"]').trigger("click");

        expect(choice.choice()).toMatchObject({ accountId: "acc-1", model: "sonnet", effort: "medium" });
        expect(view.find("[data-agent-default]").exists()).toBe(false);
    });

    it("changes the model from its Model control and goes back with Use the defaults", async () => {
        const { view, choice } = card();
        await openList(view);

        expect(view.get("[data-agent-model]").classes()).toContain("flex-wrap");
        await view.get('[data-agent-model] [data-segment="sonnet"]').trigger("click");
        expect(choice.choice()?.model).toBe("sonnet");

        await view.get("[data-use-defaults]").trigger("click");
        expect(choice.choice()).toMatchObject({ accountId: "acc-2", model: "opus", effort: "high" });
        expect(view.find("[data-use-defaults]").exists()).toBe(false);
    });

    it("closes on Enter on a choice and on Tab, and gives the focus back to the card", async () => {
        const { view } = card();
        await openList(view);
        const list = view.get('[role="dialog"] > div');

        await list.trigger("keydown", { key: "ArrowUp" });
        await list.trigger("keydown", { key: "Enter" });
        await flushPromises();

        expect(view.find('[role="dialog"]').exists()).toBe(false);
        expect(document.activeElement).toBe(view.get("[data-agent-card]").element);

        await openList(view);
        await view.get('[role="dialog"] > div').trigger("keydown", { key: "Tab" });
        await flushPromises();

        expect(view.find('[role="dialog"]').exists()).toBe(false);
    });

    it("offers Add an account in the account list while a driver is not signed in, with no line about it", async () => {
        const { view } = card();
        await openList(view);

        const add = view.get("[data-add-account]");
        expect(add.text()).toBe("Add an account");
        expect(add.attributes("href") ?? add.get("a").attributes("href")).toBe("/accounts");
        expect(view.find("[data-not-signed-in]").exists()).toBe(false);
    });

    it("offers the kept driver of the chosen account and starts on it, naming it on the card", async () => {
        const { view, choice } = card();
        await openList(view);

        await view.get('[data-agent-driver] [data-segment="kept-claude-code"]').trigger("click");

        expect(choice.choice()).toMatchObject({ family: "kept-claude-code", accountId: "acc-2", model: "opus" });
        expect(view.get("[data-agent-settings]").text()).toBe("Claude Code, kept running · opus · high");

        await view.get('[data-agent-account="acc-1"]').trigger("click");

        expect(choice.choice()).toMatchObject({ family: "claude-code", accountId: "acc-1" });
    });

    it("asks to change the defaults", async () => {
        const { view } = card();
        await openList(view);

        await view.get("[data-change-defaults]").trigger("click");

        expect(view.findComponent(AgentChoiceCard).emitted("changeDefaults")).toHaveLength(1);
    });
});
