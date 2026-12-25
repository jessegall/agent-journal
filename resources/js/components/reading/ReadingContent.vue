<script setup lang="ts">
import StateButton from "@components/button/StateButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import ReadingArticle from "@components/reading/ReadingArticle.vue";
import ReadingSkeleton from "@components/reading/ReadingSkeleton.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import type { ReadingArticleData, ReadingPageLayout } from "@/generated/types/core";

/**
 * What stands in the middle of a reading page: the page that is read, a component of its own, what a search found, or
 * what stands in while a page comes or did not load.
 */

// ----------[ Setup ]----------

defineProps<{
    shows: "nothing" | "hits" | "fault" | "skeleton" | "component" | "article";
    article: ReadingArticleData | null;
    mainComponent: ReadingPageLayout["mainComponent"];
    chapter?: string;
    pageLabel?: string;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    tryAgain: [];
}>();
</script>

<template>
    <SwitchCase :value="shows">
        <template #hits><slot name="hits" /></template>
        <template #fault>
            <ReadingState
                icon="alert"
                is-fault
                class="reading-middle"
                :title="translate('core.frontend.reading.could_not_load')"
                :detail="pageLabel"
            >
                <StateButton @click="emit('tryAgain')">{{ translate("core.frontend.words.try_again") }}</StateButton>
            </ReadingState>
        </template>
        <template #skeleton><ReadingSkeleton :chapter="chapter" /></template>
        <template #article>
            <template v-if="article">
                <ReadingArticle :key="article.title" :article="article" />
            </template>
        </template>
        <template #component>
            <template v-if="mainComponent">
                <PageComponent :named="mainComponent" v-bind="{ ...$attrs, ...(article ? { article } : {}) }" />
            </template>
        </template>
    </SwitchCase>
</template>
