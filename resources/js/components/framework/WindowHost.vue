<script setup lang="ts">
import { computed, onScopeDispose } from "vue";
import { isPropStale } from "@/composables/usePageChanges";
import { useWindowProps } from "@/composables/useWindowProps";
import { provideHostProp } from "../../framework/hostProp";
import { provideWindowKey } from "../../framework/useWindowQuery";
import { bindWindowProp } from "@/framework/windowState";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { homeWindowComponent } from "@/framework/homeWindows";
import { isComponentNode } from "@/components/ComponentView/componentNode";
import ResultView from "./ResultView.vue";

/**
 * One window on Home, or a section in a host page's slot: asks for its own optional prop unless it comes deferred, and
 * retries only that prop.
 */
const props = withDefaults(
  defineProps<{
    propName: string;
    pageKey?: string;
    askOnStart?: boolean;
    // The registration's public title, which names this window in its loading and failure words.
    subject?: string;
    // The registered key of a Home window, whose owner's component draws the window's typed data.
    windowKey?: string;
  }>(),
  { pageKey: undefined, askOnStart: true, subject: undefined, windowKey: undefined },
);

const emit = defineEmits<{ close: [] }>();
const isBatchStale = computed(() => isPropStale(props.propName));
provideHostProp(props.propName);

if (props.pageKey !== undefined) {
  provideWindowKey(props.pageKey);
  onScopeDispose(bindWindowProp(props.propName, props.pageKey));
}

const windowComponent = computed(() => (props.windowKey === undefined ? null : homeWindowComponent(props.windowKey)));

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
        <component :is="windowComponent" v-else-if="windowComponent" v-bind="data as Record<string, unknown>" />
      </template>
    </ResultView>
  </div>
</template>
