// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PathText from "./PathText.vue";

const LONG = "domain/Code/resources/js/components/a-very-long-folder-name";

function shown(path: string, props: { isSpaced?: boolean; folderClass?: string } = {}) {
    const wrapper = mount(PathText, { props: { path, ...props } });
    const [folder, name] = wrapper.element.children;

    return { wrapper, folder: folder.textContent, name: name.textContent };
}

it("shows a path without a slash as its name", () => {
    expect(shown("Order.php")).toMatchObject({ folder: "", name: "Order.php" });
});

it("keeps the end of two long paths apart from the start they share", () => {
    expect(shown(`${LONG}/Order.php`)).toMatchObject({ folder: LONG, name: "/Order.php" });
    expect(shown(`${LONG}/Invoice.php`)).toMatchObject({ folder: LONG, name: "/Invoice.php" });
});

it("puts spaces around each slash when asked", () => {
    const spaced = shown("a/b/c.ts", { isSpaced: true });

    expect(spaced.folder?.replace(/\s/g, " ")).toBe("a / b");
    expect(spaced.name?.replace(/\s/g, " ")).toBe(" / c.ts");
});

it("gives the slash before the name the look of the folder, so both can be left out together", () => {
    const { wrapper } = shown("src/Order.php", { folderClass: "max-sm:hidden" });

    expect(wrapper.findAll(".max-sm\\:hidden").map((part) => part.text())).toEqual(["src", "/"]);
});

it("marks the signs that would turn the direction of a path", () => {
    expect(shown("a/\u202egnp.ts").name).toBe("/\u2022gnp.ts");
});
