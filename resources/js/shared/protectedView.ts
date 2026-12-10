// The shared library a domain's components import as @shared/protectedView: the generation a protected view clears on,
// whether a prop is revealed, and what a view clears on a denial.
export {
    acceptedViewScope,
    isReplyCurrent as isAnswerCurrent,
    isRevealed,
    onPurge,
    protectedViewGeneration,
    purge,
    trackProtectedRead,
} from "@/composables/protectedView";
