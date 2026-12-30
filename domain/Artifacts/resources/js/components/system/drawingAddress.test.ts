import { describe, expect, it } from "vitest";
import { inTheme } from "./drawingAddress";

const frame = { address: "/artifact-screens/1?part=drawing", title: "Button", width: 520, height: 292 };

describe("The address of a drawing", () => {
    it("names the theme it is drawn in, and nothing for a system without themes", () => {
        expect(inTheme(frame, "dark").address).toBe("/artifact-screens/1?part=drawing&theme=dark");
        expect(inTheme(frame, "").address).toBe(frame.address);
    });
});
