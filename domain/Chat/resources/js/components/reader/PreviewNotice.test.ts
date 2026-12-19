// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PreviewNotice from "./PreviewNotice.vue";

const NOTICE = { icon: "file" as const, title: "No preview", text: "ZIP file, 24 MB." };

it("says why a file shows nothing, without a second download", () => {
    const view = mount(PreviewNotice, { props: { notice: NOTICE } });

    expect(view.text()).toContain("ZIP file, 24 MB.");
    expect(view.find("a").exists()).toBe(false);
});
