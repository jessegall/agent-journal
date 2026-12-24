import type { FindingFileData, FindingFilterData, FindingRuleData, OpenFindingData } from "@generated/types/plugins";
import { findingCount, pathsOf, rulesOf, type Picked, type PickedRule } from "./findingSelection";

/** The findings that are given to an agent: those the filter leaves, or of these the ones in the paths and the ids. */
export type GivenFindings = {
    filter: FindingFilterData;
    paths: string[];
    findings: string[];
    files: number;
    rules: PickedRule[];
};

/** Everything that is picked. */
export function pickedFindings(filter: FindingFilterData, picked: readonly Picked[]): GivenFindings {
    return {
        filter,
        paths: picked.filter((item) => item.id === null).map((item) => item.path),
        findings: picked.flatMap((item) => (item.id === null ? [] : [item.id])),
        files: pathsOf(picked).length,
        rules: rulesOf(picked),
    };
}

/** Every finding of a file the filter leaves. */
export function fileFindings(filter: FindingFilterData, file: FindingFileData): GivenFindings {
    return pickedFindings(filter, [{ path: file.path, id: null, rules: file.rules }]);
}

/** Every finding of a rule the filter leaves. */
export function ruleFindings(filter: FindingFilterData, rule: FindingRuleData): GivenFindings {
    return { filter, paths: [], findings: [], files: rule.files, rules: [pickedRule(rule, rule.count)] };
}

/** The one finding that is open. */
export function openFinding(finding: OpenFindingData): Picked {
    return { path: finding.path, id: finding.id, rules: [pickedRule(finding.rule, 1)] };
}

/** How many findings are given. */
export function givenCount(given: GivenFindings): number {
    return findingCount([{ path: "", id: null, rules: given.rules }]);
}

function pickedRule(rule: FindingRuleData, count: number): PickedRule {
    return { value: rule.code, label: rule.name, skill: rule.skill, count };
}
