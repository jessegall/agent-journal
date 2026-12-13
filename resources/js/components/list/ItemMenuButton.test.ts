// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { MenuData } from "@/generated/types/core";
import { shell } from "@shared/testing/shellTesting";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { reload: (...given: unknown[]) => reload(...given) },
}));

const { default: ItemMenuButton } = await import("./ItemMenuButton.vue");
const { provideMenuHost } = await import("@shared/useContextMenu");

const MENU: MenuData = { key: "record", subject: "document:1", groups: [], forms: [] };

/** The dots inside a link, under a menu host, with what the host opened. */
function draw(menu: MenuData | null = null) {
    const followed = vi.fn();
    let host: ReturnType<typeof provideMenuHost> | null = null;
    const Shell = defineComponent({
        setup: () => {
            host = provideMenuHost();

            return () =>
                h("a", { href: "/documents/1", onClick: followed }, [
                    h(ItemMenuButton, { mark: "record/document:1", subject: "Release notes", menu }),
                ]);
        },
    });
    const view = mount(Shell, { attachTo: document.body });

    return { view, followed, host: () => host! };
}

afterEach(() => {
    document.body.innerHTML = "";
    reload.mockReset();
});

describe("the item menu button", () => {
    it("is named after its record", () => {
        expect(draw().view.get("[data-item-menu]").attributes("aria-label")).toBe("More actions for Release notes");
    });

    it("opens its mark's menu below itself without following the link around it", async () => {
        const { view, followed, host } = draw();
        await view.get("[data-item-menu]").trigger("click");

        expect(host().opened.value?.target.mark).toBe("record/document:1");
        expect(host().opened.value?.target.opener).toBe(view.get("[data-item-menu]").element);
        expect(reload).toHaveBeenCalledTimes(1);
        expect(followed).not.toHaveBeenCalled();
    });

    it("shows a menu the page holds already without reading it again", async () => {
        const { view, host } = draw(MENU);
        await view.get("[data-item-menu]").trigger("click");

        expect(host().menu.value).toBe(MENU);
        expect(host().status.value).toBe("ready");
        expect(reload).not.toHaveBeenCalled();
    });
});
