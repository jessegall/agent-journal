<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, watchEffect } from "vue";
import ProblemConsole from "../components/problems/ProblemConsole.vue";
import { reportBrowserErrors } from "../components/problems/browserErrorReports";
import { isRevealed } from "@shared/protectedView";
import { useShellOverlays } from "@shared/shellOverlays";
import type { ProblemSummaryData } from "@generated/types/problems";
import type { ViewerData } from "@shared/CoreTypes";

/**
 * The problems console in the shell, for the admitted owner alone: the summary must name the viewer and still be
 * revealed in this tab. It notifies the shell whether problems may open, so the palette, the help and the shortcut offer them,
 * and sends the owner's browser errors to the server.
 */
const page = usePage<{ viewer: ViewerData; problemSummary?: ProblemSummaryData }>();
const { canOpenProblems } = useShellOverlays();
const isOwnersConsole = computed(
    () =>
        page.props.viewer.type === "owner" &&
        page.props.problemSummary?.ownerId === page.props.viewer.id &&
        isRevealed("problemSummary"),
);

watchEffect(() => {
    canOpenProblems.value = isOwnersConsole.value;
});

// The owner's browser errors become problems on the server; nobody else's are sent.
watchEffect((onCleanup) => {
    if (isOwnersConsole.value) {
        onCleanup(reportBrowserErrors());
    }
});
</script>

<template>
    <template v-if="isOwnersConsole">
        <ProblemConsole />
    </template>
</template>
