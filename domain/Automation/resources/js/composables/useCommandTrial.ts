import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { preview } from "@generated/routes/automation_checks";
import type { CheckResultData } from "@generated/types/automation";
import { clockTime } from "@shared/format";
import { useViewerEvent } from "@shared/useViewerEvent";

type Check = { place: string; target: string; command: string };
type TrialResult = { trial: string; result: CheckResultData };
type TrialReceipt = { trial: string; result?: CheckResultData };

/**
 * Runs the command of a check once, apart from the automation it belongs to. A change of the command or of where it runs
 * takes its outcome away.
 */
export function useCommandTrial(check: () => Check) {
    const result = ref<CheckResultData | null>(null);
    const hasFailed = ref(false);
    const isRunning = ref(false);
    const ranAt = ref("");
    const request = useHttp<Record<string, never>, TrialReceipt>({});
    let activeTrial: string | null = null;

    useViewerEvent<TrialResult>(".automation.check.preview", showResult);

    function forget(): void {
        activeTrial = null;
        request.cancel();
        result.value = null;
        hasFailed.value = false;
        isRunning.value = false;
    }

    async function run(): Promise<void> {
        forget();

        const trial = crypto.randomUUID();
        activeTrial = trial;
        isRunning.value = true;

        const receipt = await request
            .transform(() => ({ ...check(), trial }))
            .post(preview().url)
            .catch(() => null);

        if (trial !== activeTrial) return;

        if (receipt !== null) {
            if (receipt.result) showResult({ trial, result: receipt.result });
            return;
        }

        activeTrial = null;
        isRunning.value = false;
        hasFailed.value = true;
    }

    function showResult(preview: TrialResult): void {
        if (preview.trial !== activeTrial) return;

        activeTrial = null;
        isRunning.value = false;
        result.value = preview.result;
        ranAt.value = clockTime(new Date().toISOString());
    }

    watch(() => [check().target, check().command], forget);

    onBeforeUnmount(forget);

    return { result, hasFailed, isRunning, ranAt, run };
}
