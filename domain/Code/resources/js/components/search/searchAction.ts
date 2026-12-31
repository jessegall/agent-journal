import type { SearchTab } from "../../composables/useSearchKeys";

/** One action of the editor, as the search window lists it: `run` after the window closed, or `types` in its field. */
export type SearchAction = { label: string; keys?: string; run?: () => void; types?: string; in?: SearchTab };
