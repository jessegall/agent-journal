// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import PathText from "@components/text/PathText.vue";
import FileStatus from "./FileStatus.vue";

it("shows the path of the file in front with the one piece that shows a path", () => {
    const path = "domain/Code/resources/js/components/a-very-long-folder-name/Order.php";
    const status = mount(FileStatus, { props: { branch: null, path, text: null, place: { line: 1, column: 1 } } });

    expect(status.findComponent(PathText).props()).toMatchObject({ path, isSpaced: true });
});

it("shows no path while no file is open", () => {
    const status = mount(FileStatus, {
        props: { branch: null, path: null, text: null, place: { line: 1, column: 1 } },
    });

    expect(status.findComponent(PathText).exists()).toBe(false);
});
