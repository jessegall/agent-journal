// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { UploadResource } from "@shared/CoreTypes";

vi.mock("@components/icon/Icon.vue", () => ({ default: { template: "<i />" } }));

const { default: MessageAttachments } = await import("./MessageAttachments.vue");

function upload(id: string, name: string, size: number): UploadResource {
    return {
        id,
        actorType: "user",
        actorId: "user-1",
        messageId: "m1",
        name,
        mimeType: "text/plain",
        size,
        createdAt: "2026-12-03T12:00:00Z",
        updatedAt: "2026-12-03T12:00:00Z",
    };
}

describe("MessageAttachments", () => {
    it("lists each file a message carries by its name and size", () => {
        const list = mount(MessageAttachments, {
            props: { attachments: [upload("u1", "notes.txt", 512), upload("u2", "plan.pdf", 3 * 1024 * 1024)] },
        });

        const items = list.findAll("li").map((item) => item.text());

        expect(items).toEqual(["notes.txt512 B", "plan.pdf3.0 MB"]);
    });
});
