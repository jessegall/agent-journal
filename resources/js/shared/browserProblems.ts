import { readonly, shallowRef } from "vue";

export type BrowserProblem = {
    readonly message: string;
    readonly source: string;
};

const BROWSER_PROBLEM_LIMIT = 25;
const problems = shallowRef<readonly BrowserProblem[]>([]);

export const browserProblems = readonly(problems);

export function recordBrowserProblem(problem: BrowserProblem): void {
    const others = problems.value.filter(
        ({ message, source }) => message !== problem.message || source !== problem.source,
    );
    problems.value = [problem, ...others].slice(0, BROWSER_PROBLEM_LIMIT);
}

export function clearBrowserProblems(): void {
    problems.value = [];
}
