import type { IconName } from "@components/icon/Icon.vue";
import type { PanelStart } from "../../editorLayout";

/** A panel of the editor: its name and icon, the place it starts in, and whether it brings a head of its own. */
export type EditorPanel = PanelStart & { label: string; icon: IconName; hasHead?: boolean };
