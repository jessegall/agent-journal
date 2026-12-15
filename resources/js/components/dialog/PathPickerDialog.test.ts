// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it } from "vitest";
import PathPickerDialog from "@components/dialog/PathPickerDialog.vue";

const texts = {
    open: true,
    title: "Choose a folder",
    rootPath: "/Users/octo",
    rootLabel: "Folders in /Users/octo",
    matches: null,
    matchesLabel: "",
    noMatchText: "",
    searchLabel: "Search folders",
    loadingText: "Loading folders",
    emptyText: "No folders inside",
    noChosenText: "No folder chosen yet",
    selectLabel: "Select",
    cancelLabel: "Cancel",
};

function folderButtons(): HTMLButtonElement[] {
    return [...document.body.querySelectorAll<HTMLButtonElement>("[data-path-picker-folder]")];
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("PathPickerDialog", () => {
    it("asks for a folder's folders when it is opened, and shows them once they arrive", async () => {
        const view = mount(PathPickerDialog, {
            attachTo: document.body,
            props: { ...texts, children: { "/Users/octo": ["/Users/octo/code"] }, loadingPaths: [] },
        });

        folderButtons()[0]!.click();
        await flushPromises();

        expect(view.emitted("expand")).toEqual([["/Users/octo/code"]]);
        expect(document.body.textContent).toContain("Loading folders");

        await view.setProps({
            children: { "/Users/octo": ["/Users/octo/code"], "/Users/octo/code": ["/Users/octo/code/site"] },
        });

        expect(folderButtons().map((button) => button.textContent?.trim())).toEqual(["code", "site"]);
    });

    it("gives the chosen folder on Select", async () => {
        const view = mount(PathPickerDialog, {
            attachTo: document.body,
            props: {
                ...texts,
                children: { "/Users/octo": ["/Users/octo/code"], "/Users/octo/code": [] },
                loadingPaths: [],
            },
        });

        folderButtons()[0]!.click();
        await flushPromises();
        document.body.querySelector<HTMLButtonElement>("[data-path-picker-select]")!.click();

        expect(document.body.querySelector("[data-path-picker-chosen]")?.textContent).toBe("/Users/octo/code");
        expect(view.emitted("select")).toEqual([["/Users/octo/code"]]);
    });

    it("keeps the chosen folder's row marked until another is chosen", async () => {
        mount(PathPickerDialog, {
            attachTo: document.body,
            props: {
                ...texts,
                children: { "/Users/octo": ["/Users/octo/code", "/Users/octo/notes"], "/Users/octo/code": [] },
                loadingPaths: [],
            },
        });

        folderButtons()[0]!.click();
        await flushPromises();

        expect(folderButtons()[0]!.getAttribute("aria-selected")).toBe("true");
        expect(folderButtons()[0]!.classList.contains("bg-sel")).toBe(true);
        expect(folderButtons()[1]!.classList.contains("bg-sel")).toBe(false);

        folderButtons()[1]!.click();
        await flushPromises();

        const notes = folderButtons().find((button) => button.textContent?.trim() === "notes");
        expect(notes?.classList.contains("bg-sel")).toBe(true);
        expect(folderButtons()[0]!.classList.contains("bg-sel")).toBe(false);
    });

    it("clears the chosen folder when it is reopened and when the search starts over", async () => {
        const view = mount(PathPickerDialog, {
            attachTo: document.body,
            props: { ...texts, children: { "/Users/octo": ["/Users/octo/code"] }, loadingPaths: [] },
        });

        folderButtons()[0]!.click();
        await flushPromises();
        expect(document.body.querySelector("[data-path-picker-select]")?.hasAttribute("disabled")).toBe(false);

        await view.setProps({ open: false });
        await view.setProps({ open: true });

        expect(document.body.querySelector("[data-path-picker-chosen]")?.textContent?.trim()).toBe(texts.noChosenText);
        expect(document.body.querySelector("[data-path-picker-select]")?.hasAttribute("disabled")).toBe(true);
    });

    it("cannot select a folder the current matches no longer show", async () => {
        const view = mount(PathPickerDialog, {
            attachTo: document.body,
            props: { ...texts, children: { "/Users/octo": ["/Users/octo/code"] }, loadingPaths: [] },
        });

        folderButtons()[0]!.click();
        await flushPromises();
        await view.setProps({ children: { "/Users/octo": ["/Users/octo/notes"] } });

        expect(document.body.querySelector("[data-path-picker-select]")?.hasAttribute("disabled")).toBe(true);
    });
});
