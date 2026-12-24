import { describe, expect, it } from "vitest";
import {
    countsOf,
    divisionOf,
    gigabytes,
    megabytesIn,
    numbersBetween,
    stopsBetween,
    wholeNumberIn,
} from "./resourceDivision";

describe("the sums behind the sliders of Resources", () => {
    it("stops at each gigabyte, at the most and at the extra values within them", () => {
        expect(stopsBetween(1536, 4200)).toEqual([1536, 2560, 3584, 4200]);
        expect(stopsBetween(4096, 6144, [5632, 9000])).toEqual([4096, 5120, 5632, 6144]);
        expect(numbersBetween(1, 4)).toEqual([1, 2, 3, 4]);
    });

    it("takes the largest division and the largest numbers that fit", () => {
        const divisions = [
            { total: 4096, services: 2048, free: 512, agents: 1536 },
            { total: 4608, services: 2048, free: 512, agents: 2048 },
        ];

        expect(divisionOf(5000, divisions).total).toBe(4608);
        expect(divisionOf(1000, divisions).total).toBe(4096);

        const counts = [
            { memory: 0, agents: 1, commands: 1 },
            { memory: 3072, agents: 2, commands: 1 },
        ];

        expect(countsOf(3000, counts).agents).toBe(1);
        expect(countsOf(3072, counts).agents).toBe(2);
    });

    it("reads typed gigabytes and whole numbers, and nothing from other words", () => {
        expect(megabytesIn("11.5")).toBe(11776);
        expect(megabytesIn(" 11,5 ")).toBe(11776);
        expect(megabytesIn("much")).toBeNull();
        expect(megabytesIn("0")).toBeNull();
        expect(wholeNumberIn("40")).toBe(40);
        expect(wholeNumberIn("2.5")).toBeNull();
        expect(wholeNumberIn("")).toBeNull();
    });

    it("writes gigabytes with one decimal, and a whole number plain when asked", () => {
        expect(gigabytes(8602)).toBe("8.4");
        expect(gigabytes(10240)).toBe("10.0");
        expect(gigabytes(10240, true)).toBe("10");
        expect(gigabytes(10752, true)).toBe("10.5");
    });
});
