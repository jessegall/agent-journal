// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { useForm } from "@inertiajs/vue3";
import { describe, expect, it } from "vitest";

const source = readFileSync("app/Http/Data/CreationFormData.php", "utf8");

describe("the names a field of a creation form cannot have", () => {
    it("are the keys the installed useForm has itself", () => {
        const list = source.slice(source.indexOf("RESERVED_NAMES = ["), source.indexOf("];"));
        const refused = [...list.matchAll(/'(\w+)'/g)].map((match) => match[1]);

        expect(refused.sort()).toEqual(Object.keys(useForm({})).sort());
    });
});
