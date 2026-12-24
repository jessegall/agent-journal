// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it } from "vitest";
import { nextTick } from "vue";
import type { PlacedReply, ReplyPlace } from "../../composables/useMissedReplies";
import MissedReplies from "./MissedReplies.vue";

function reply(id: string, place: ReplyPlace): PlacedReply {
    return { id, position: id, at: "2026-12-23T12:00:00Z", text: `Reply ${id}`, place };
}

function controlWith(replies: PlacedReply[], { hasArrived = false, isAtNewest = false } = {}) {
    return mount(MissedReplies, { props: { replies, hasArrived, isAtNewest }, attachTo: document.body });
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("MissedReplies", () => {
    it("goes to the nearest reply above and below, and counts each side", async () => {
        const control = controlWith([
            reply("a", "above"),
            reply("b", "above"),
            reply("c", "below"),
            reply("d", "below"),
        ]);

        expect(control.get("[data-missed-count]").text()).toBe("4 missed");
        expect(control.get("[data-previous-missed]").text()).toBe("2");
        expect(control.get("[data-next-missed]").text()).toBe("2");

        await control.get("[data-previous-missed]").trigger("click");
        await control.get("[data-next-missed]").trigger("click");

        expect(control.emitted("show")).toEqual([["b"], ["c"]]);
    });

    it("goes to the newest message when no missed reply stands below", async () => {
        const control = controlWith([reply("a", "above")]);

        await control.get("[data-to-newest]").trigger("click");

        expect(control.emitted("newest")).toHaveLength(1);
        expect(
            controlWith([reply("a", "above")], { isAtNewest: true })
                .find("[data-to-newest]")
                .exists(),
        ).toBe(false);
    });

    it("says so when a reply came in below", () => {
        const control = controlWith([reply("a", "above"), reply("b", "below")], { hasArrived: true });

        expect(control.get("[data-next-missed]").text()).toBe("New");
    });

    it("lists them, to go to one or to read all", async () => {
        const control = controlWith([reply("a", "above"), reply("b", "above")]);

        await control.get("[data-missed-count]").trigger("click");
        await nextTick();
        await control.get("[data-missed-reply=a]").trigger("click");

        expect(control.emitted("show")).toEqual([["a"]]);

        await control.get("[data-missed-count]").trigger("click");
        await nextTick();
        await control.get("[data-read-all]").trigger("click");

        expect(control.emitted("readAll")).toHaveLength(1);
    });
});
