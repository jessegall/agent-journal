// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChangedFileList from "./ChangedFileList.vue";

describe("ChangedFileList", () => {
    it("draws one line per changed file", () => {
        const view = mount(ChangedFileList, { props: { files: ["src/A.php", "README.md"] } });

        expect(view.findAll("li").map((line) => line.text())).toEqual(["src/A.php", "README.md"]);
    });
});
