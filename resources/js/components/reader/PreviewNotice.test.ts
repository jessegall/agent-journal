// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PreviewNotice from "./PreviewNotice.vue";

const NOTICE = { icon: "file" as const, title: "No preview", text: "ZIP file, 24 MB." };

it("says why a file shows nothing and offers its download", () => {
    const download = { label: "Download", icon: null, href: "/files/u1", dialog: null, options: [], isDrafted: false };
    const view = mount(PreviewNotice, { props: { notice: NOTICE, download } as never });

    expect(view.text()).toContain("ZIP file, 24 MB.");
    expect(view.get("a[download]").attributes("href")).toBe("/files/u1");
});

it("offers no download for a file that is gone", () => {
    const view = mount(PreviewNotice, { props: { notice: NOTICE } });

    expect(view.find("a").exists()).toBe(false);
});
