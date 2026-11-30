<script setup lang="ts">
import { computed } from "vue";
import { isPropStale } from "@/composables/usePageChanges";
import { useWindowProps } from "@/composables/useWindowProps";
import { provideHostProp } from "../../framework/hostProp";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { isComponentNode } from "@/components/ComponentView/componentNode";
import ResultView from "./ResultView.vue";

/**
 * A section in a host page's slot: asks for its own optional prop unless it comes deferred, and retries only that prop.
 */
const props = withDefaults(
  defineProps<{
    propName: string;
    askOnStart?: boolean;
    // The registration's public title, which names this section in its loading and failure words.
    subject?: string;
  }>(),
  { askOnStart: true, subject: undefined },
);

const isBatchStale = computed(() => isPropStale(props.propName));
provideHostProp(props.propName);

const { result, keptData, retry } = useWindowProps(
  props.propName,
  () => props.askOnStart,
);
</script>

<template>
  <div class="contents">
    <ResultView
      :result="result"
      :kept-data="keptData"
      :subject="subject ?? 'this section'"
      placement="section"
      :is-batch-stale="isBatchStale"
      @retry="retry"
    >
      <template #content="{ data }">
        <ComponentView v-if="isComponentNode(data)" :node="data" />
      </template>
    </ResultView>
  </div>
</template>
