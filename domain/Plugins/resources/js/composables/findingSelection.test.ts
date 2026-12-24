import { describe, expect, it } from "vitest";
import { ref } from "vue";
import type { FindingFilterData } from "@generated/types/plugins";
import { NO_FILTER } from "./findingLinks";
import { pathsOf, rulesOf, useFindingSelection, type Picked } from "./findingSelection";

const file = (path: string, count: number): Picked => ({
    path,
    id: null,
    rules: [{ value: "wide", label: "Wide", skill: null, count }],
});

const line = (path: string, id: string): Picked => ({ ...file(path, 1), id });

describe("the picked findings", () => {
    it("counts a file once, also when a finding of it was picked before", () => {
        const selection = useFindingSelection(
            () => "counted",
            () => NO_FILTER,
        );

        selection.toggle(line("a.php", "one"));
        selection.toggle(file("a.php", 4));
        selection.toggle(file("b.php", 2));

        expect(selection.count.value).toBe(6);
        expect(selection.fileCount.value).toBe(2);
        expect(selection.isPicked("a.php", "other")).toBe(true);
        expect(pathsOf(selection.picked.value)).toEqual(["a.php", "b.php"]);
        expect(rulesOf(selection.picked.value)).toEqual([{ value: "wide", label: "Wide", skill: null, count: 6 }]);
    });

    it("lets go of what is picked again", () => {
        const selection = useFindingSelection(
            () => "let go",
            () => NO_FILTER,
        );

        selection.toggle(line("a.php", "one"));
        selection.toggle(line("a.php", "one"));

        expect(selection.count.value).toBe(0);
    });

    it("keeps what is picked under each filter apart, so what is given is what was counted", () => {
        const filter = ref<FindingFilterData>(NO_FILTER);
        const selection = useFindingSelection(
            () => "apart",
            () => filter.value,
        );

        selection.toggle(file("a.php", 4));
        filter.value = { ...NO_FILTER, rules: ["wide"] };
        expect(selection.count.value).toBe(0);

        filter.value = NO_FILTER;
        expect(selection.count.value).toBe(4);
    });
});
