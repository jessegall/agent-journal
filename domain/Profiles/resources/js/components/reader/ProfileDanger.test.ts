// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ProfileDanger from "./ProfileDanger.vue";

describe("the delete of a profile", () => {
    it("asks again in the same row and deletes only on the second Delete", async () => {
        const view = mount(ProfileDanger, { props: { name: "Worker" } });

        await view.get("[data-profile-delete]").trigger("click");
        expect(view.emitted("delete")).toBeUndefined();
        expect(view.text()).toContain("Delete Worker?");

        await view.get("[data-profile-delete-confirm]").trigger("click");
        expect(view.emitted("delete")).toHaveLength(1);
    });
});
