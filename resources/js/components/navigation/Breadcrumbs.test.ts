// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Breadcrumbs from "./Breadcrumbs.vue";

const steps = ["Projects", "Atlas", "Storage", "Backups"].map((label) => ({ label, href: `/${label}` }));

function pathOf(count: number) {
    return mount(Breadcrumbs, { props: { steps: steps.slice(0, count), title: "Cleanup" } });
}

describe("Breadcrumbs", () => {
    it("links to each page above and names the open page without a link", () => {
        const path = pathOf(2);

        expect(path.findAll("[data-breadcrumb-link]").map((link) => link.attributes("href"))).toEqual([
            "/Projects",
            "/Atlas",
        ]);
        expect(path.get("[aria-current=page]").text()).toBe("Cleanup");
        expect(path.find("[data-breadcrumb-menu]").exists()).toBe(false);
    });

    it("keeps the first and the last step of a long path and puts the rest behind three dots", () => {
        const path = pathOf(4);

        expect(path.findAll("[data-breadcrumb-link]").map((link) => link.text())).toEqual(["Projects", "Backups"]);
        expect(path.find("[data-breadcrumb-menu]").exists()).toBe(true);
    });
});
