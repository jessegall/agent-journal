import { expect, it } from "vitest";
import { h } from "vue";
import { renderToString } from "vue/server-renderer";
import InitialsAvatar from "./InitialsAvatar.vue";

// Written out as text, as the document of a test drops a size that follows the width of its container.
it("shows every pair in letters of 42 hundredths of its circle, however wide the pair", async () => {
    for (const pair of ["MW", "MV", "IL", "A"]) {
        const avatar = await renderToString(h(InitialsAvatar, { initials: pair }));

        expect(avatar).toContain(pair);
        expect(avatar).toContain("font-size:42cqw");
    }
});
