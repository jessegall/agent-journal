// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import ReaderFieldChange from "./ReaderFieldChange.vue";

const post = vi.spyOn(router, "post");

beforeEach(() => {
    post.mockImplementation(() => undefined);
});

afterEach(() => {
    post.mockReset();
});

const props = { label: "Task prefix", value: "AJ", change: { name: "shortName", href: "/change" } };

describe("a value changed where it stands", () => {
    it("is saved once it is left, and only when it is another one", async () => {
        const input = mount(ReaderFieldChange, { props }).get("input");

        await input.trigger("blur");
        expect(post).not.toHaveBeenCalled();

        await input.setValue(" PORT ");
        await input.trigger("blur");
        expect(post).toHaveBeenCalledWith("/change", { shortName: "PORT" }, expect.anything());
    });

    it("shows why it was refused, until the old value is put back", async () => {
        const field = mount(ReaderFieldChange, { props });
        const input = field.get("input");

        post.mockImplementation((_href, _data, options) => options?.onError?.({ shortName: "Taken" }));

        await input.setValue("PORT");
        await input.trigger("blur");
        await nextTick();
        expect(field.get("[role=alert]").text()).toBe("Taken");

        await input.trigger("keydown", { key: "Escape" });
        expect(field.find("[role=alert]").exists()).toBe(false);
        expect(input.element.value).toBe("AJ");
    });
});
