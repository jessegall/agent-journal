import type { Limit } from "@generated/types/automation";
import { translate } from "@shared/translate";

/**
 * How often an automation may run at most, as the choices of a menu.
 */
export const LIMIT_CHOICES: { value: Limit; label: string }[] = [
    { value: "none", label: translate("automation.frontend.limit.none") },
    { value: "hourly", label: translate("automation.frontend.limit.hourly") },
    { value: "daily", label: translate("automation.frontend.limit.daily") },
    { value: "once", label: translate("automation.frontend.limit.once") },
];
