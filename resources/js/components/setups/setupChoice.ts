import { router } from "@inertiajs/vue3";
import { choose } from "@/routes/setups";
import type { SetupCursorData } from "@generated/types/setups";

/**
 * Makes one of the choices the setup's open step offers, at the revision the page was drawn for.
 */
export function chooseSetupStep(cursor: SetupCursorData, choice: string): void {
    router.post(choose({ run: cursor.runId, choice }).url, { revision: cursor.revision });
}
