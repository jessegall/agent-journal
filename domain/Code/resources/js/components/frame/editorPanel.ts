import type { IconName } from "@components/icon/Icon.vue";
import type { PanelStart } from "../../editorLayout";

/** A panel of the editor: its name and icon, and the place it starts in. */
export type EditorPanel = PanelStart & { label: string; icon: IconName };
