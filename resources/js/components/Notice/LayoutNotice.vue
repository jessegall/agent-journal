<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@/components/library/Button.vue";
import EmptyState from "@/components/library/EmptyState.vue";
import Icon from "@/components/library/Icon.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import RowSkeleton from "@/components/library/RowSkeleton.vue";
import StaleListNotice from "@/components/library/StaleListNotice.vue";
import SwitchCase from "@/components/library/SwitchCase.vue";
import { useHostProp } from "@/framework/hostProp";
import type { LayoutNotice } from "@/generated/types/core";

// A notice of a declared layout: an empty state, placeholder rows while a read is pending, a stale notice or a failure
// whose Retry reads only this window's prop again, a polite status line, an error naming what could not be read, a
// callout card with its actions, or a titled message that alerts on a refusal.
defineProps<{ node: LayoutNotice }>();
const hostProp = useHostProp();

function retry(): void {
  router.reload({ only: [hostProp] });
}
</script>

<template>
  <SwitchCase :value="node.style">
    <template #empty>
      <EmptyState
        icon="info"
        :title="node.text ?? ''"
        :text="node.detail ?? undefined"
      />
    </template>
    <template #skeleton>
      <RowSkeleton :rows="node.placeholders" :label="node.text ?? ''" />
    </template>
    <template #stale>
      <StaleListNotice :reason="node.text ?? ''" @retry="retry" />
    </template>
    <template #error>
      <div role="alert" data-layout-notice="error">
        <EmptyState
          icon="alert"
          :title="node.text ?? ''"
          :text="node.detail ?? undefined"
        />
      </div>
    </template>
    <template #status>
      <!-- The region stays while its text is empty, so the words that come later are announced. -->
      <p role="status" aria-live="polite" data-layout-notice="status" class="text-text-2">
        {{ node.text }}
      </p>
    </template>
    <template #retry>
      <div role="alert" data-layout-notice="retry" class="flex items-center gap-3">
        <p class="text-text-2">{{ node.text }}</p>
        <Button variant="bordered" size="sm" @click="retry">Retry</Button>
      </div>
    </template>
    <template #callout>
      <div
        role="status"
        data-layout-notice="callout"
        class="flex max-w-110 items-start gap-2.5 rounded-card border border-border-2 bg-raised px-3.5 py-3"
      >
        <Icon name="alert" :size="14" class="mt-0.5 text-text-2" />
        <div class="flex min-w-0 flex-col">
          <b class="font-medium text-text">{{ node.text }}</b>
          <template v-if="node.detail !== null">
            <p class="mt-0.75 mb-2.5 text-small leading-normal text-text-3">{{ node.detail }}</p>
          </template>
          <div class="flex gap-2">
            <template v-for="child in node.children" :key="child.key">
              <ComponentView :node="child" />
            </template>
          </div>
        </div>
      </div>
    </template>
    <template #default>
      <div
        :role="node.style === 'refusal' ? 'alert' : undefined"
        :data-layout-notice="node.style"
        class="rounded border border-line px-3 py-2"
      >
        <p class="font-semibold text-text">{{ node.text }}</p>
        <template v-if="node.detail !== null">
          <p class="text-text-2">{{ node.detail }}</p>
        </template>
      </div>
    </template>
  </SwitchCase>
</template>
