// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import CommentLocation from "./CommentLocation.vue";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload: (options: unknown) => reload(options) },
}));

vi.mock("@library/hostProp", () => ({ useHostProp: () => "reader" }));

describe("CommentLocation", () => {
    it("asks the page's host prop for the comment's place, so the record that holds the comments answers it", () => {
        mount(CommentLocation, { props: { target: "task:3", commentId: "comment-1" } });

        expect(reload).toHaveBeenCalledWith(
            expect.objectContaining({ only: ["reader"], data: { commentLocation: "comment-1" } }),
        );
    });
});
