// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Field from "@components/form/Field.vue";

describe("Field", () => {
    it("shows its placeholder in the input or the textarea", () => {
        const single = mount(Field, { props: { label: "Title", modelValue: "", placeholder: "Description" } });
        const multiple = mount(Field, {
            props: { label: "Brief", modelValue: "", multiline: true, placeholder: "Done looks like" },
        });

        expect(single.get("input").attributes("placeholder")).toBe("Description");
        expect(multiple.get("textarea").attributes("placeholder")).toBe("Done looks like");
    });

    it("names its input with the label and keeps the typed value", async () => {
        const view = mount(Field, {
            props: { id: "title", label: "Title", modelValue: "" },
        });

        expect(view.get("label").attributes("for")).toBe("title");
        expect(view.get("input").attributes("id")).toBe("title");
        await view.get("input").setValue("A board");
        expect(view.emitted("update:modelValue")?.at(-1)).toEqual(["A board"]);
    });

    it("points aria-describedby at the hint and the error and marks the input invalid", () => {
        const view = mount(Field, {
            props: {
                id: "goal",
                label: "Goal",
                modelValue: "",
                hint: "One line",
                error: "Required",
            },
        });
        const input = view.get("input");

        expect(input.attributes("aria-invalid")).toBe("true");
        expect(input.attributes("aria-describedby")).toBe("goal-hint goal-error");
        expect(view.get("#goal-hint").text()).toBe("One line");
        expect(view.get("#goal-error").text()).toBe("Required");
        expect(view.get("#goal-error").classes()).toContain("text-danger-text");
    });

    it("has no description and is not invalid without a hint or an error", () => {
        const input = mount(Field, {
            props: { id: "name", label: "Name", modelValue: "" },
        }).get("input");

        expect(input.attributes("aria-invalid")).toBeUndefined();
        expect(input.attributes("aria-describedby")).toBeUndefined();
    });

    it("is 30 px high in md and 28 px in sm, and draws a textarea when multiline", () => {
        expect(
            mount(Field, { props: { label: "A", modelValue: "" } })
                .get("input")
                .classes(),
        ).toContain("h-7.5");
        expect(
            mount(Field, { props: { label: "A", modelValue: "", size: "sm" } })
                .get("input")
                .classes(),
        ).toContain("small-input");

        const area = mount(Field, {
            props: { label: "A", modelValue: "", multiline: true, rows: 7 },
        }).get("textarea");

        expect(area.attributes("rows")).toBe("7");
        expect(area.classes()).toContain("resize-y");
    });

    it("submits on Enter from a one-line field outside a form, and on Command or Control with Enter from a textarea", async () => {
        const line = mount(Field, { props: { label: "A", modelValue: "" } });
        const area = mount(Field, {
            props: { label: "A", modelValue: "", multiline: true },
        });

        await line.get("input").trigger("keydown", { key: "Enter" });
        expect(line.emitted("submit")).toHaveLength(1);

        await area.get("textarea").trigger("keydown", { key: "Enter" });
        expect(area.emitted("submit")).toBeUndefined();
        await area.get("textarea").trigger("keydown", { key: "Enter", metaKey: true });
        await area.get("textarea").trigger("keydown", { key: "Enter", ctrlKey: true });
        expect(area.emitted("submit")).toHaveLength(2);
    });

    it("hides a secret and keeps the browser from filling a code", () => {
        const secret = mount(Field, {
            props: { label: "Key", modelValue: "", secret: true },
        }).get("input");
        const code = mount(Field, {
            props: { label: "Code", modelValue: "", code: true },
        }).get("input");

        expect(secret.attributes("type")).toBe("password");
        expect(secret.attributes("autocomplete")).toBe("new-password");
        expect(code.attributes("autocomplete")).toBe("one-time-code");
    });

    it("lets a secret field of a sign-in ask for the current password", () => {
        const password = mount(Field, {
            props: { label: "Password", modelValue: "", secret: true, autocomplete: "current-password" },
        }).get("input");

        expect(password.attributes("autocomplete")).toBe("current-password");
    });

    it("takes an email address in an email field", () => {
        const address = mount(Field, { props: { label: "Email", modelValue: "", email: true } }).get("input");

        expect(address.attributes("type")).toBe("email");
    });
});
