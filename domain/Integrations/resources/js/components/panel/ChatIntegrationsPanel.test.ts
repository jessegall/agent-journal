// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import { rememberAsked } from "@shared/askedActions";
import { panelHosted } from "@shared/testing/panelHost";
import type {
    ChatIntegrationData,
    ChatIntegrationsData,
    ChatRepositoryLineData,
    ChatRepositoryPickerData,
} from "@generated/types/integrations";

const choose = vi.fn();
const router = vi.hoisted(() => ({ reload: vi.fn(), post: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router,
    usePage: () => ({ props: {}, url: "/chats/1/integrations" }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose }) }));

const { default: ChatIntegrationsPanel } = await import("./ChatIntegrationsPanel.vue");

beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
});

afterEach(() => {
    vi.runAllTimers();
    vi.useRealTimers();
});

enableAutoUnmount(afterEach);

const actionOf = (label: string) => ({ label, method: "post", href: `/actions/${label}` }) as never;

function accountOf(values: Partial<ChatIntegrationData>): ChatIntegrationData {
    return {
        image: null,
        key: "github",
        icon: "github",
        name: "GitHub",
        line: "ada",
        needsViewer: false,
        isOff: false,
        access: "Chosen",
        choices: ["Off", "Chosen", "All"].map((label) => ({
            label,
            action: actionOf(label),
            isCurrent: label === "Chosen",
            level: null,
            line: null,
        })),
        action: null,
        ...values,
    };
}

function lineOf(name: string): ChatRepositoryLineData {
    return {
        key: name,
        owner: "acme/",
        name,
        line: null,
        note: null,
        remove: actionOf(`remove ${name}`),
        undo: actionOf(`undo ${name}`),
        ask: null,
    };
}

function draw(values: Partial<ChatIntegrationsData>, picker?: ChatRepositoryPickerData) {
    const integrations: ChatIntegrationsData = {
        accounts: [accountOf({})],
        hasRepositories: true,
        repositories: [lineOf("shop"), lineOf("tools")],
        emptyNote: "",
        canAdd: true,
        isOnMachine: false,
        manageHref: "/integrations",
        ...values,
    };

    return mount(panelHosted(ChatIntegrationsPanel), { props: { integrations, picker } });
}

it("saves another access with one press, and nothing for the one it has", async () => {
    const panel = draw({});

    await panel.find("[data-segment='Chosen']").trigger("click");
    expect(choose).not.toHaveBeenCalled();

    await panel.find("[data-segment='All']").trigger("click");
    expect(choose).toHaveBeenCalledWith(expect.objectContaining({ label: "All" }));
});

it("shows the pressed access at once, until the journal answered", async () => {
    const panel = draw({});
    const chosen = () => panel.find("[data-access-control] [aria-checked='true']").text();

    const { onFinish } = rememberAsked(
        panel.getComponent(ChatIntegrationsPanel).props("integrations")!.accounts[0].choices[2].action,
    );
    await nextTick();
    expect(chosen()).toBe("All");

    onFinish!({} as never);
    await nextTick();
    expect(chosen()).toBe("Chosen");
});

it("keeps a removed repository in its place with Undo", async () => {
    const panel = draw({});

    await panel.find("[data-chat-repository='shop'] [data-remove-repository]").trigger("click");
    await panel.setProps({
        integrations: {
            ...panel.getComponent(ChatIntegrationsPanel).props("integrations")!,
            repositories: [lineOf("tools")],
        },
    });

    const rows = panel.findAll("[data-chat-repository]").map((row) => row.attributes("data-chat-repository"));
    expect(rows).toEqual(["shop", "tools"]);

    await panel.find("[data-undo-remove]").trigger("click");
    expect(choose).toHaveBeenLastCalledWith(expect.objectContaining({ label: "undo shop" }));
});

it("keeps Undo beside a removed repository when the card moves to another place", async () => {
    const card = draw({ repositories: [lineOf("shop")] });

    await card.find("[data-remove-repository]").trigger("click");
    card.unmount();

    const moved = draw({ repositories: [] });

    await moved.find("[data-undo-remove]").trigger("click");

    expect(choose).toHaveBeenLastCalledWith(expect.objectContaining({ label: "undo shop" }));
});

it("shows the account of somebody else in words, with the one action there is", () => {
    const panel = draw({ accounts: [accountOf({ choices: [], action: actionOf("Turn off") })] });

    expect(panel.find("[data-access-control]").exists()).toBe(false);
    expect(panel.find("[data-account-action]").text()).toBe("Turn off");
});

it("reads the repositories once Add opens them, and a tick saves at once", async () => {
    const picker: ChatRepositoryPickerData = {
        groups: [
            {
                key: "acme",
                name: "acme",
                addHref: "/add",
                options: ["shop", "tools"].map((name) => ({
                    repository: `acme/${name}`,
                    label: name,
                    isWholeOwner: false,
                    line: "",
                    note: "",
                    removeHref: name === "tools" ? "/remove" : null,
                    isListed: name === "tools",
                })),
            },
        ],
        isCutOff: false,
        failure: null,
        notReached: null,
        isPending: false,
        address: "/chats/one/repositories",
    };
    const panel = draw({}, picker);

    expect(router.reload).not.toHaveBeenCalled();

    await panel.find("[data-add-repository]").trigger("click");
    expect(router.reload).toHaveBeenCalledOnce();

    await panel.find("[data-repository-option='acme/shop']").trigger("click");
    expect(router.post).toHaveBeenLastCalledWith(
        "/add",
        { repository: "acme/shop", isWholeOwner: false },
        expect.anything(),
    );

    await panel.find("[data-repository-option='acme/tools']").trigger("click");
    expect(router.post).toHaveBeenLastCalledWith("/remove", {}, expect.anything());

    await panel.find("input").setValue("tool");
    expect(panel.findAll("[data-repository-option]")).toHaveLength(1);
});
