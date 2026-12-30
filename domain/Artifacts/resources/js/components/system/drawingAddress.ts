import type { ScreenFrameData } from "@generated/types/artifacts";

/** The frame drawn in the theme; a system without themes keeps its address. */
export function inTheme(frame: ScreenFrameData, theme: string): ScreenFrameData {
    return theme === "" ? frame : { ...frame, address: `${frame.address}&theme=${encodeURIComponent(theme)}` };
}
