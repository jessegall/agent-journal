// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));
vi.mock("@generated/routes/accounts", () => ({ accounts: () => ({ url: "/accounts" }) }));
vi.mock("../../../profiles/components/addAccount/AddAccountWizard.vue", () => ({
    default: defineComponent({
        props: { request: { type: Object, default: null } },
        emits: ["close"],
        setup(props, { emit }) {
            return () =>
                h("div", { "data-wizard": props.request === null ? "closed" : props.request.kind }, [
                    h("button", { onClick: () => emit("close", "closed") }, "Close"),
                ]);
        },
    }),
}));

const { default: AddAccountSection } = await import("./AddAccountSection.vue");

function part() {
    return mount(AddAccountSection, {
        props: { addForm: { records: [], methods: [], attempts: [] } } as never,
    });
}

describe("AddAccountSection", () => {
    it("opens the add-account wizard at once, for a new account", () => {
        expect(part().find("[data-wizard]").attributes("data-wizard")).toBe("new");
    });

    it("opens on the renewal of the account its page names, and on a new account for one it does not hold", () => {
        const records = [{ id: "account-1", driver: "claude-code" }];
        const renewing = mount(AddAccountSection, {
            props: { addForm: { records, methods: [], attempts: [] }, renewed: "account-1" } as never,
        });
        const unknown = mount(AddAccountSection, {
            props: { addForm: { records, methods: [], attempts: [] }, renewed: "elsewhere" } as never,
        });

        expect([
            renewing.find("[data-wizard]").attributes("data-wizard"),
            unknown.find("[data-wizard]").attributes("data-wizard"),
        ]).toEqual(["again", "new"]);
    });

    it("goes back to the plain account list when the wizard closes", async () => {
        const view = part();

        await view.find("button").trigger("click");

        expect(view.find("[data-wizard]").attributes("data-wizard")).toBe("closed");
        expect(visit).toHaveBeenCalledWith("/accounts");
    });
});
