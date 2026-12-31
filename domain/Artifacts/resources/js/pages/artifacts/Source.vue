<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
import type { ArtifactHeadData, ArtifactLineData, ArtifactSourceData } from "@generated/types/artifacts";
import { translate } from "@shared/translate";
import type { ReaderTitleExtensionData } from "@generated/types/core";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import ArtifactLine from "../../components/ArtifactLine.vue";

/**
 * The source of a version: what its screens leave out, its files, and the open one as text.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
    source: ArtifactSourceData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownPath = computed(() => props.source.files.find((file) => file.isShown)?.path);
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-source>
        <ArtifactHeader :head="head" :line="line" open="source" />
        <ArtifactLine :head="head" :line="line" :title-extensions="titleExtensions" />
        <div class="min-h-0 flex-1 overflow-auto p-4 text-body" scroll-region>
            <template v-if="source.leftOut.length > 0">
                <section class="mb-4" data-left-out>
                    <h2 class="m-0 text-body font-medium text-text">{{ translate("artifacts.frontend.left_out") }}</h2>
                    <ul class="m-0 pl-4 text-text-2">
                        <template v-for="entry in source.leftOut" :key="entry">
                            <li>{{ entry }}</li>
                        </template>
                    </ul>
                </section>
            </template>
            <div class="flex flex-wrap items-start gap-4">
                <nav class="flex w-56 flex-none flex-col gap-0.5 max-sm:w-full">
                    <template v-for="file in source.files" :key="file.path">
                        <Link
                            :href="file.href"
                            preserve-scroll
                            :aria-current="file.isShown || undefined"
                            class="flex gap-2 rounded-control px-2 py-1 focus-visible:outline-2 focus-visible:outline-focus"
                            :class="file.isShown ? 'bg-sel text-text' : 'text-text-2 hover:bg-hover'"
                            data-source-file
                        >
                            <span class="min-w-0 flex-1 truncate">{{ file.path }}</span>
                            <span class="flex-none text-small text-text-3">{{ file.size }}</span>
                        </Link>
                    </template>
                </nav>
                <div class="min-w-0 flex-1 basis-96">
                    <template v-if="source.code !== null">
                        <CodeLines
                            class="overflow-hidden rounded-md"
                            is-whole
                            :label="shownPath"
                            :code="source.code"
                            :language="source.language"
                        />
                    </template>
                    <template v-if="source.note !== null">
                        <p class="m-0 text-text-3">{{ source.note }}</p>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
