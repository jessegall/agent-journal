// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import type { ReceiverChoiceData } from "@generated/types/core";
import type { BookNewPage } from "@generated/types/books";
import { shell } from "@shared/testing/shellTesting";

interface Asked {
    data: { writer: string };
    only: string[];
    onCancelToken: (token: { cancel: () => void }) => void;
    onSuccess: () => void;
}

const asked: Asked[] = [];
const cancelled: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: Record<string, unknown>) =>
        reactive({ ...data, errors: {}, processing: false, transform: () => ({ post: () => undefined }) }),
    setLayoutProps: () => undefined,
    usePage: () => ({ props: { shell }, flash: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        on: () => () => undefined,
        reload: (question: Asked) => {
            asked.push(question);
            question.onCancelToken({ cancel: () => cancelled.push(question.data.writer) });
        },
    },
}));

const { default: NewBook } = await import("./New.vue");
const { default: NewBookWriter } = await import("../../components/NewBookWriter.vue");
const { default: NewBookProject } = await import("../../components/NewBookProject.vue");

/** Who can be chosen: an agent by its chat, or a user. */
function choice(value: string, label: string, isAgent: boolean): ReceiverChoiceData {
    return { value, label, isAgent, isChosen: false, detail: null, icon: null, mark: null };
}

const PAGE: BookNewPage = {
    title: "New book",
    breadcrumbs: [],
    hasTopBar: false,
    newBook: {
        type: "empty",
        types: [],
        projects: [],
        writers: [
            { title: "Chats", choices: [choice("ada", "Shop", true), choice("bo", "Garden", true)] },
            { title: "Users", choices: [choice("me", "Tester", false)] },
        ],
        writer: "me",
        createHref: "/actions/CreateBook",
    },
};

function page() {
    return mount(NewBook, { props: PAGE, global: { stubs: { PagesButton: true, Breadcrumbs: true } } });
}

type Page = ReturnType<typeof page>;

async function choose(shown: Page, writer: string): Promise<void> {
    shown.getComponent(NewBookWriter).vm.$emit("update:modelValue", writer);
    await nextTick();
}

/** The page once the answer to the question is there. */
async function answer(shown: Page, question: Asked, project: string | null): Promise<void> {
    await shown.setProps({ writerProject: project });
    question.onSuccess();
    await nextTick();
}

function projectField(shown: Page): boolean {
    return shown.findComponent(NewBookProject).exists();
}

afterEach(() => {
    asked.length = 0;
    cancelled.length = 0;
});

describe("the page of a new book", () => {
    it("starts with the user as writer, who chooses the project", () => {
        const shown = page();

        expect(shown.getComponent(NewBookWriter).props("modelValue")).toBe("me");
        expect(projectField(shown)).toBe(true);
        expect(asked).toEqual([]);
    });

    it("names the project an agent brings and offers no other", async () => {
        const shown = page();

        await choose(shown, "ada");

        expect(projectField(shown)).toBe(false);
        expect(asked[0]).toMatchObject({ data: { writer: "ada" }, only: ["writerProject"] });
        expect(shown.find("[data-writer-project]").exists()).toBe(false);

        await answer(shown, asked[0]!, "Atlas");

        expect(shown.get("[data-writer-project]").text()).toBe("Atlas");
    });

    it("never shows the project of the agent chosen before", async () => {
        const shown = page();

        await choose(shown, "ada");
        await answer(shown, asked[0]!, "Atlas");
        await choose(shown, "bo");

        expect(cancelled).toEqual(["ada"]);
        expect(shown.find("[data-writer-project]").exists()).toBe(false);

        await answer(shown, asked[1]!, null);

        expect(shown.find("[data-writer-project]").exists()).toBe(false);

        await choose(shown, "me");

        expect(projectField(shown)).toBe(true);
        expect(asked).toHaveLength(2);
    });
});
