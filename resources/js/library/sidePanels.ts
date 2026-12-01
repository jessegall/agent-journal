// The shared library a domain's components import as @library/sidePanels: the shell's stack of side panels.
export { offerBeside, useSidePanels } from "@/composables/sidePanels";
export type { BesideHost, SidePanel } from "@/composables/sidePanels";
export { provideSidePanel } from "@/components/shell/sidePanelContext";
export type { SidePanelPlace } from "@/components/shell/sidePanelContext";
export { useSidePanel } from "@/components/shell/sidePanelContext";
