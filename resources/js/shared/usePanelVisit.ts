// The shared library a domain's components import as @shared/usePanelVisit: one mounted handle per panel group that
// opens its protected props in one visit and clears only the keys it holds.
export type { PanelState, PanelVisit, PanelVisitOptions } from "@/framework/usePanelVisit";
export { PanelGroupOverlap, usePanelVisit } from "@/framework/usePanelVisit";
export { useOccurrence } from "@/framework/useOccurrence";
