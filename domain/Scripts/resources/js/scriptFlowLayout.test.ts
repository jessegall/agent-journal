import { expect, it } from "vitest";
import type { ScriptFlowStepData } from "@generated/types/scripts";
import { layoutFlow } from "./scriptFlowLayout";

const step = (keyword: string, line: number, yes: ScriptFlowStepData[] = [], no: ScriptFlowStepData[] = []) =>
    ({ keyword, text: null, line, yes, no }) as ScriptFlowStepData;
const flow = (steps: ScriptFlowStepData[]) => ({ trigger: "StopRequested", line: 1, endLine: 9, steps });

it("stands a run of steps under each other on one line, from its trigger to its end", () => {
    const layout = layoutFlow(flow([step("REQUIRE", 2), step("SEND", 3)]), 408);

    expect(layout.nodes.map((node) => node.keyword)).toEqual(["ON", "REQUIRE", "SEND", "END"]);
    expect(new Set(layout.nodes.map((node) => node.x + node.width / 2))).toEqual(new Set([204]));
    expect(layout.nodes.map((node) => node.y)).toEqual([...layout.nodes.map((node) => node.y)].sort((a, b) => a - b));
});

it("puts yes and no beside each other and joins them under the longest", () => {
    const layout = layoutFlow(flow([step("IF", 2, [step("SEND", 3), step("SEND", 4)], [step("REQUIRE", 6)])]), 408);
    const at = (line: number) => layout.nodes.find((node) => node.line === line)!;

    expect(at(3).y).toBe(at(6).y);
    expect(at(3).x + at(3).width).toBeLessThan(at(6).x);
    expect(at(9).y).toBeGreaterThan(at(4).y);
    expect(layout.labels.map((label) => label.text)).toEqual(["yes", "no"]);
});

it("grows wider than it was given before a box gets too narrow to read", () => {
    const nested = step("IF", 3, [step("SEND", 4)], [step("SEND", 6)]);
    const layout = layoutFlow(flow([step("IF", 2, [nested], [step("IF", 8, [step("SEND", 9)], [])])]), 408);

    expect(layout.width).toBeGreaterThan(408);
    expect(Math.min(...layout.nodes.map((node) => node.width))).toBeGreaterThanOrEqual(124);
    expect(Math.min(...layout.nodes.map((node) => node.x))).toBeGreaterThanOrEqual(0);
});
