// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { beforeEach, describe, expect, it } from "vitest";
import WhereCards from "@components/list/WhereCards.vue";
import NewChatComposer from "../../components/form/NewChatComposer.vue";
import New from "./New.vue";

const props = {
    layout: {},
    panel: {},
    form: {
        name: null,
        start: { account: null, model: null, effort: null, project: null },
        entries: [],
        terminals: [],
        elsewhere: { label: "Docker", line: "" },
        asksWhere: true,
        offersLink: true,
    },
    accountOptions: [],
    machineAccountOptions: [],
    choiceOptions: [],
    projectOptions: { projects: [], repositories: [] },
    startSection: null,
    machineOptions: [],
    folderOptions: [],
};

function page() {
    return shallowMount(New, {
        props: props as never,
        global: { stubs: { ChatPageLayout: { template: "<div><slot /></div>" } } },
    });
}

beforeEach(() => sessionStorage.clear());

describe("New chat", () => {
    it("asks where the chat works", () => {
        const view = page();

        expect(view.findComponent(WhereCards).exists()).toBe(true);
        expect(view.findComponent(NewChatComposer).exists()).toBe(false);
    });

    it("opens the message box at once for a drafted message", () => {
        sessionStorage.setItem("new-chat-message", "Add a CSV export");

        const view = page();

        expect(view.findComponent(WhereCards).exists()).toBe(false);
        expect(view.findComponent(NewChatComposer).exists()).toBe(true);
    });
});
