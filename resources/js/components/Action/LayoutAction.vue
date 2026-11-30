<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { ref, useId } from "vue";
import Button from "@/components/library/Button.vue";
import Icon from "@/components/library/Icon.vue";
import type { IconName } from "@/components/library/Icon.vue";
import { useHostProp } from "@/framework/hostProp";
import { useWindowReload } from "@/framework/useWindowQuery";
import type { LayoutAction } from "@/generated/types/core";
import type { WindowResult } from "@/generated/types/page-props";
import { useAppendTarget } from "@/components/List/listPaging";
import { useLayoutForm } from "@/components/layout/layoutForm";

// An action of a declared layout: a link to a page, led by its icon, a link that changes only its own window's query,
// or a disabled button whose reason stays readable beside it. An appending action reads the next rows into its window
// and can be pressed again after a failure.
const props = defineProps<{ node: LayoutAction }>();
const reload = useWindowReload();
const page = usePage();
const form = useLayoutForm();
const hostProp = useHostProp();
const appendTarget = useAppendTarget();
const isReading = ref(false);
const failed = ref(false);
const reasonId = `layout-reason-${useId()}`;
const style = props.node.style;
const size = props.node.size;

function act(): void {
  const action = props.node.action;

  if (action.href === undefined && Object.keys(action.query).length > 0) {
    reload(action.query);
  }
}

function showMore(): void {
  const action = props.node.action;
  if (isReading.value || action.appendTo === undefined) {
    return;
  }

  const target = action.appendTo;
  isReading.value = true;
  failed.value = false;
  appendTarget.value = target;

  reload(action.query, {
    onSuccess: () => {
      const result = page.props[hostProp] as WindowResult<unknown> | undefined;
      failed.value = result?.status !== "ready";
    },
    onNetworkError: () => {
      failed.value = true;

      return true;
    },
    onHttpException: () => {
      failed.value = true;

      return true;
    },
    onFinish: () => {
      isReading.value = false;
      appendTarget.value = failed.value ? target : null;
    },
  });
}
</script>

<template>
  <template v-if="node.action.reason">
    <span class="inline-flex items-center gap-2">
      <Button
        :variant="style"
        :size="size"
        disabled
        :aria-describedby="reasonId"
        >{{ node.text }}</Button
      >
      <span :id="reasonId" class="text-small text-text-3">{{
        node.action.reason
      }}</span>
    </span>
  </template>
  <template v-else-if="node.action.submits">
    <Button
      type="submit"
      :variant="style"
      :size="size"
      :pending="form?.processing ?? false"
      >{{ node.text }}</Button
    >
  </template>
  <template v-else-if="node.action.appendTo">
    <span class="inline-flex items-center gap-2">
      <Button
        :variant="style"
        :size="size"
        :pending="isReading"
        @click="showMore"
        >{{ node.text }}</Button
      >
      <template v-if="failed">
        <span role="alert" class="text-small text-danger"
          >More could not be read. The rows above are kept.</span
        >
      </template>
    </span>
  </template>
  <template v-else>
    <Button
      :variant="style"
      :size="size"
      :href="node.action.href"
      @click="act"
    >
      <template v-if="node.detail" #icon>
        <Icon :name="node.detail as IconName" :size="14" />
      </template>
      {{ node.text }}
    </Button>
  </template>
</template>
