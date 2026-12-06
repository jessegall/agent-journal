// The shared library a domain's components import as @shared/keyedPost: a change posted through Inertia once under its
// request key, settled as accepted, refused or uncertain (doc 'Shared action contract').
export type { KeyedPostOutcome } from "@/framework/keyedPost";
export { keyedPost, useKeyedForm } from "@/framework/keyedPost";
