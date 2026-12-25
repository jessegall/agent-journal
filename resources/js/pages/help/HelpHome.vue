<script setup lang="ts">
import AreaLink from "@components/help/AreaLink.vue";
import SubjectLink from "@components/help/SubjectLink.vue";
import { translate } from "@shared/translate";
import type { HelpHomePage } from "@/generated/types/core";

/**
 * The first page of the help, under its search: every subject, and the two parts for those who build.
 */

// ----------[ Setup ]----------

defineProps<Pick<HelpHomePage, "subjects" | "areas">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="mt-9 flex flex-col max-[760px]:mt-6" data-help-home>
        <h2 class="m-0 text-small leading-4 font-normal text-text-3 max-[760px]:text-body">
            {{ translate("core.frontend.help.subjects") }}
        </h2>
        <nav
            :aria-label="translate('core.frontend.help.subjects')"
            class="mt-2 grid grid-cols-3 gap-x-9 max-[760px]:grid-cols-2 max-[760px]:gap-x-4"
        >
            <template v-for="subject in subjects" :key="subject.href">
                <SubjectLink :link="subject" />
            </template>
        </nav>
        <h2 class="m-0 mt-9 text-small leading-4 font-normal text-text-3 max-[760px]:text-body">
            {{ translate("core.frontend.help.build") }}
        </h2>
        <nav
            :aria-label="translate('core.frontend.help.build')"
            class="mt-3.5 grid grid-cols-2 gap-3 max-[760px]:grid-cols-1"
        >
            <template v-for="area in areas" :key="area.href">
                <AreaLink :link="area" />
            </template>
        </nav>
    </div>
</template>
