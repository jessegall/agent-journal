<script setup lang="ts">
import VersionList from "@components/editor/VersionList.vue";
import type { ArtifactHeadData, ArtifactLineData } from "@generated/types/artifacts";
import type { EditorVersionData, ReaderTitleExtensionData } from "@generated/types/core";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";

/**
 * Every kept version of an artifact.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    versions: EditorVersionData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-versions>
        <ArtifactHeader :head="head" :line="line" open="history" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="min-h-0 flex-1 overflow-auto p-2" scroll-region>
            <VersionList class="mx-auto max-w-160" :versions="versions" />
        </div>
    </div>
</template>
