import { router } from "@inertiajs/vue3";
import { choose } from "@/routes/setups";
import { SLIDE_BACK_FLASH } from "@/layouts/setupSlide";
import type { SetupCursorData } from "@generated/types/setups";

/**
 * Makes one of the choices the setup's open step offers, at the revision the page was drawn for.
 */
export function chooseSetupStep(cursor: SetupCursorData, choice: string): void {
    router.post(choose({ run: cursor.runId, choice }).url, { revision: cursor.revision });
}

/**
 * Goes back to the setup's step before by the step's own back choice; the step it opens slides in from the left.
 */
export function goBackInSetup(cursor: SetupCursorData, choice: string): void {
    router.post(choose({ run: cursor.runId, choice }).url, { revision: cursor.revision }, { flash: SLIDE_BACK_FLASH });
}
