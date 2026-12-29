// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import SearchField from "@components/form/SearchField.vue";
import { panelHosted } from "@shared/testing/panelHost";
import type { ChatRepositoryPickerData } from "@generated/types/integrations";

const router = vi.hoisted(() => ({ reload: vi.fn(), post: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router,
    usePage: () => ({ props: {}, url: "/chats/1/integrations" }),
}));

const channel = vi.hoisted(() => ({
    subscription: { subscribed: false },
    heard: null as null | (() => void),
    subscribed(then: () => void) {
        this.heard = then;
    },
}));

vi.mock("@shared/echo", () => ({
    journalEcho: () => ({ connector: { channels: { "private-journal.user.1": channel } } }),
}));

const { default: ChatRepositoryPicker } = await import("./ChatRepositoryPicker.vue");

beforeEach(() => vi.clearAllMocks());

/** What GitHub gives for an address; all repositories without one. */
function pickerOf(repository: string, address: string | null = null): ChatRepositoryPickerData {
    const option = {
        repository,
        label: repository,
        isWholeOwner: false,
        line: "",
        note: "",
        removeHref: null,
        isListed: false,
    };

    return {
        groups: [{ key: "found", name: "Found", addHref: "/add", options: [option] }],
        isCutOff: false,
        failure: null,
        notReached: null,
        isPending: false,
        address,
    };
}

it("looks up each address that is not among all of them, whatever stood there before", async () => {
    const props = { picker: pickerOf("acme/site"), count: 0, manageHref: "/integrations" };
    const page = mount(panelHosted(ChatRepositoryPicker), { props });
    const field = page.findComponent(SearchField);
    const addresses = () => router.reload.mock.calls.map(([options]) => options.data.address);

    async function type(words: string): Promise<void> {
        field.vm.$emit("update:modelValue", words);
        await nextTick();
        field.vm.$emit("search", words);
        await nextTick();
    }

    await type("acme/site");
    expect(addresses()).toEqual([""]);

    await type("octocat/Spoon-Knife");
    await page.setProps({ picker: pickerOf("octocat/Spoon-Knife", "octocat/Spoon-Knife") });
    await type("https://github.com/octocat/Spoon-Knife");
    expect(addresses()).toEqual(["", "octocat/Spoon-Knife"]);

    await type("https://github.com/octocat/Hello-World");
    await type("acme/site");
    await type("crash");
    expect(addresses().slice(2)).toEqual(["https://github.com/octocat/Hello-World", "acme/site", ""]);

    await type("git.example.com:3000/group/sub/site");
    expect(addresses().at(-1)).toBe("git.example.com:3000/group/sub/site");
});

it("asks again about the pasted address when the whole list arrives once a worker read it", async () => {
    const waiting = { ...pickerOf("acme/site"), groups: [], isPending: true };
    const page = mount(panelHosted(ChatRepositoryPicker), {
        props: { picker: waiting, count: 0, manageHref: "/integrations" },
    });
    const field = page.findComponent(SearchField);

    expect(page.find("[data-nothing-found]").exists()).toBe(false);

    field.vm.$emit("update:modelValue", "octocat/Spoon-Knife");
    await nextTick();
    field.vm.$emit("search", "octocat/Spoon-Knife");
    router.reload.mock.calls.at(-1)?.[0].onFinish();
    await page.setProps({ picker: pickerOf("acme/site") });

    expect(router.reload.mock.calls.at(-1)?.[0].data.address).toBe("octocat/Spoon-Knife");
});
