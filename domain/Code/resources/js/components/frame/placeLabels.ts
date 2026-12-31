import { translate } from "@shared/translate";
import type { PlaceName } from "../../editorLayout";

/** What each place is called. */
export const PLACE_LABELS: { place: PlaceName; label: string }[] = [
    { place: "left", label: translate("code.frontend.places.left") },
    { place: "right", label: translate("code.frontend.places.right") },
    { place: "bottom", label: translate("code.frontend.places.bottom") },
];
