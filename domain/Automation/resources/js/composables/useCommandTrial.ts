import { useHttp } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import { preview } from "@generated/routes/automation_checks";
import type { CheckResultData } from "@generated/types/automation";
import { clockTime } from "@shared/format";

type Check = { place: string; target: string; command: string };

/**
 * Runs the command of a check once, apart from the automation it belongs to. A change of the command or of where it runs
 * takes its outcome away.
 */
export function useCommandTrial(check: () => Check) {
    const result = ref<CheckResultData | null>(null);
    const hasFailed = ref(false);
    const isRunning = ref(false);
    const ranAt = ref("");
    const request = useHttp<Record<string, never>, CheckResultData>({});
    let newest = 0;

    function forget(): void {
        newest++;
        request.cancel();
        result.value = null;
        hasFailed.value = false;
        isRunning.value = false;
    }

    async function run(): Promise<void> {
        forget();

        const trial = newest;
        isRunning.value = true;

        const output = await request
            .transform(() => check())
            .post(preview().url)
            .catch(() => null);

        if (trial !== newest) return;

        isRunning.value = false;
        result.value = output;
        hasFailed.value = output === null;
        ranAt.value = clockTime(new Date().toISOString());
    }

    watch(() => [check().target, check().command], forget);

    onBeforeUnmount(forget);

    return { result, hasFailed, isRunning, ranAt, run };
}
