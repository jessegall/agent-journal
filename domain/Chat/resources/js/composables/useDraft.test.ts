// @vitest-environment happy-dom
import { effectScope, ref } from "vue";
import { beforeEach, describe, expect, it } from "vitest";
import { useDraft } from "./useDraft";

function draftOf(key: string) {
    const chat = ref(key);
    const body = ref("");

    effectScope().run(() => useDraft(() => chat.value, body));

    return { chat, body };
}

describe("useDraft", () => {
    beforeEach(() => window.localStorage.clear());

    it("gives back what was written before a reload, until it is sent", () => {
        draftOf("a").body.value = "Half a thought";

        const again = draftOf("a");

        expect(again.body.value).toBe("Half a thought");

        again.body.value = "";

        expect(draftOf("a").body.value).toBe("");
    });

    it("keeps the words of each chat apart", () => {
        const { chat, body } = draftOf("a");

        body.value = "For a";
        chat.value = "b";

        expect(body.value).toBe("");

        body.value = "For b";
        chat.value = "a";

        expect(body.value).toBe("For a");
    });
});
