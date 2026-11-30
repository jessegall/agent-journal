<script setup lang="ts">
import type { Component } from "vue";
import { computed, onScopeDispose } from "vue";
import { isPropStale } from "@/composables/usePageChanges";
import { useWindowProps } from "@/composables/useWindowProps";
import { provideHostProp } from "../../framework/hostProp";
import { provideWindowKey } from "../../framework/useWindowQuery";
import { bindWindowProp } from "@/framework/windowState";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { isComponentNode } from "@/components/ComponentView/componentNode";
import ResultView from "./ResultView.vue";

/**
 * One window on Home, or a section in a host page's slot: asks for its own optional prop unless it comes deferred, and
 * retries only that prop.
 */
const props = withDefaults(
  defineProps<{
    component?: Component;
    propName: string;
    pageKey?: string;
    askOnStart?: boolean;
    // The registration's public title, which names this window in its loading and failure words.
    subject?: string;
  }>(),
  { pageKey: undefined, askOnStart: true, subject: undefined },
);

const emit = defineEmits<{ close: [] }>();
const isBatchStale = computed(() => isPropStale(props.propName));
provideHostProp(props.propName);

if (props.pageKey !== undefined) {
  provideWindowKey(props.pageKey);
  onScopeDispose(bindWindowProp(props.propName, props.pageKey));
}

const { result, keptData, retry } = useWindowProps(
  props.propName,
  () => props.askOnStart,
);
</script>

<template>
  <div
    :class="pageKey === undefined ? 'contents' : 'h-full min-h-0 overflow-auto'"
  >
    <ResultView
      :result="result"
      :kept-data="keptData"
      :is-window="pageKey !== undefined"
      :subject="
        subject ?? (pageKey !== undefined ? 'this window' : 'this section')
      "
      :placement="pageKey !== undefined ? 'pane' : 'section'"
      :is-batch-stale="isBatchStale"
      @retry="retry"
      @close="emit('close')"
    >
      <template #content="{ data }">
        <ComponentView v-if="isComponentNode(data)" :node="data" />
        <component v-else-if="pageKey === undefined" :is="component" :data="data" />
        <component
          v-else
          :is="component"
          v-bind="data as Record<string, unknown>"
        />
      </template>
    </ResultView>
  </div>
</template>
