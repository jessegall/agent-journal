// The shared library a domain's components import as @shared/sidePanels: the shell's stack of side panels.
export { offerBeside, useSidePanels } from "@/composables/sidePanels";
export type { BesideHost, SidePanel } from "@/composables/sidePanels";
export { provideSidePanel } from "@components/shell/sidePanelContext";
export type { SidePanelPosition } from "@components/shell/sidePanelContext";
export { useSidePanel } from "@components/shell/sidePanelContext";
