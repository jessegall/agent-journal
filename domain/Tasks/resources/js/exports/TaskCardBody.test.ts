// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { TaskCardData } from "@generated/types/tasks";
import TaskCardBody from "./TaskCardBody.vue";

describe("TaskCardBody", () => {
    it("shows its line, and nothing without one", () => {
        const written = mount(TaskCardBody, { props: { card: { line: "Wrote the fix." } as TaskCardData } });
        const empty = mount(TaskCardBody, { props: { card: { line: "" } as TaskCardData } });

        expect(written.get("[data-task-card-line]").text()).toBe("Wrote the fix.");
        expect(empty.find("p").exists()).toBe(false);
    });
});
