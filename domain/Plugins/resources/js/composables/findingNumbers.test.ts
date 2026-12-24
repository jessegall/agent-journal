import { describe, expect, it } from "vitest";
import { barWidth, numberText, splitPath, shareText } from "./findingNumbers";

describe("the numbers of the findings", () => {
    it("sets thousands apart", () => expect(numberText(6804)).toBe("6,804"));

    it.each([
        [305, 560, "54%"],
        [5, 560, "<1%"],
        [0, 0, ""],
    ])("says which part %i of %i is", (count, total, text) => expect(shareText(count, total)).toBe(text));

    it("draws a bar beside the longest one", () => {
        expect(barWidth(5, 20)).toBe("25%");
        expect(barWidth(0, 0)).toBe("0%");
    });

    it("splits a path before the name of its file", () => {
        expect(splitPath("src/Models/Order.php")).toEqual({ folder: "src/Models/", name: "Order.php" });
        expect(splitPath("Order.php")).toEqual({ folder: "", name: "Order.php" });
    });
});
