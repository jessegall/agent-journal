import { router } from "@inertiajs/vue3";
import { watch } from "vue";
import type { WatchStopHandle } from "vue";
import { browserErrors } from "@generated/routes/problems";
import { browserProblems } from "@shared/browserProblems";
import type { BrowserProblem } from "@shared/browserProblems";

/**
 * The errors this tab already sent, by message and source, so each is reported once.
 */
const reported = new Set<string>();

function keyOf(problem: BrowserProblem): string {
    return `${problem.message}\n${problem.source}`;
}

/**
 * Sends every error this tab has not sent yet in one request beside whatever visit is running, and takes back only
 * the problems' summary.
 */
function report(problems: readonly BrowserProblem[]): void {
    const unsent = problems.filter((problem) => !reported.has(keyOf(problem)));

    if (!unsent.length) {
        return;
    }

    unsent.forEach((problem) => reported.add(keyOf(problem)));
    router.post(
        browserErrors.url(),
        { errors: unsent.map(({ message, source }) => ({ message, source })) },
        { async: true, preserveState: true, preserveScroll: true, only: ["problemSummary"], showProgress: false },
    );
}

/**
 * Reports to the server every error the app's own scripts raised in this tab, the ones before the call too, so each
 * becomes a problem; answers how to stop.
 */
export function reportBrowserErrors(): WatchStopHandle {
    return watch(browserProblems, report, { immediate: true });
}
