// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { expect, it, vi } from "vitest";

const reload = vi.hoisted(() => vi.fn());
const page = reactive({ props: {}, flash: {} as Record<string, unknown>, url: "/records" });

vi.mock("@inertiajs/vue3", () => ({ router: { reload }, usePage: () => page }));
vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => "div" }));

const { default: DialogHost } = await import("./DialogHost.vue");
const { useDialog } = await import("@shared/useDialog");

it("opens the dialog the server names, and reads it with the values that came with it", async () => {
    const reference = { key: "records.preview", recordId: null, component: { owner: null, path: "a" } };
    const view = mount(DialogHost);

    page.flash = { dialog: { ...reference, values: { repository: "example" } } };
    await view.vm.$nextTick();

    expect(useDialog().opened.value?.reference).toEqual(reference);
    expect(reload.mock.calls[0][0]).toMatchObject({ only: ["dialog"], data: { repository: "example" } });
});
