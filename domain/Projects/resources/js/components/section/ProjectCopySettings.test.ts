// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { defineComponent, h, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ProjectCopySettingsData } from "@generated/types/projects";

interface CopyForm {
    prepareCommand: string;
    alsoSend: string;
}

const posts: { href: string; data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (initial: CopyForm) => {
        let transform: (data: CopyForm) => unknown = (data) => data;

        const form = reactive({
            ...initial,
            errors: {},
            processing: false,
            isDirty: true,
            defaults: () => undefined,
            transform(next: (data: CopyForm) => unknown) {
                transform = next;

                return form;
            },
            post(href: string) {
                posts.push({ href, data: transform({ prepareCommand: form.prepareCommand, alsoSend: form.alsoSend }) });
            },
        });

        return form;
    },
}));

const { default: ProjectCopySettings } = await import("./ProjectCopySettings.vue");

const Field = defineComponent({
    props: { modelValue: { type: String, required: true } },
    emits: ["update:modelValue"],
    setup(props, { emit }) {
        return () =>
            h("textarea", {
                value: props.modelValue,
                onInput: (event: Event) => emit("update:modelValue", (event.target as HTMLTextAreaElement).value),
            });
    },
});

function settingsOf(prepareCommand: string | null, alsoSend: string[]): ProjectCopySettingsData {
    return {
        prepareCommand,
        alsoSend,
        save: { href: "/projects/1/copy", label: "Save" } as ProjectCopySettingsData["save"],
        link: {} as ProjectCopySettingsData["link"],
        folders: [],
        linkLine: null,
    };
}

function show(settings: ProjectCopySettingsData) {
    return shallowMount(ProjectCopySettings, { props: { settings }, global: { stubs: { Field } } });
}

function valuesIn(shown: ReturnType<typeof show>): string[] {
    return shown.findAll("textarea").map((input) => (input.element as HTMLTextAreaElement).value);
}

describe("ProjectCopySettings", () => {
    beforeEach(() => {
        posts.length = 0;
    });

    it("shows settings that changed elsewhere", async () => {
        const shown = show(settingsOf("composer install", [".env"]));

        await shown.setProps({ settings: settingsOf("npm install", [".env", "config/local.json"]) });

        expect(valuesIn(shown)).toEqual(["npm install", ".env\nconfig/local.json"]);
    });

    it("keeps what was typed, and saves it with what changed elsewhere", async () => {
        const shown = show(settingsOf("composer install", [".env"]));

        await shown.findAll("textarea")[0].setValue("npm run setup");
        await shown.setProps({ settings: settingsOf("composer install", [".env", "config/local.json"]) });

        expect(valuesIn(shown)).toEqual(["npm run setup", ".env\nconfig/local.json"]);

        await shown.get("form").trigger("submit");

        expect(posts).toEqual([
            {
                href: "/projects/1/copy",
                data: { prepareCommand: "npm run setup", alsoSend: [".env", "config/local.json"] },
            },
        ]);
    });
});
