<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { nextTick, onScopeDispose, ref, useTemplateRef, watch } from "vue";
import FormErrors from "@/components/library/FormErrors.vue";
import LayoutConfirmation from "@/components/layout/LayoutConfirmation.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { formSendingHooks } from "@/composables/usePageChanges";
import { useHostProp } from "@/framework/hostProp";
import type { LayoutForm, LayoutFormData } from "@/generated/types/core";
import {
  inertiaMethods,
  type LayoutFormValues,
  provideLayoutForm,
  startingValues,
  useFormDraft,
  useFormSent,
} from "@/components/layout/layoutForm";

// A form of a declared layout: it sends its fields to its one registered action and reloads only its window's prop, so
// errors show in place with the input kept. A keyed form keeps its request key until answered, a form with a question asks
// first, and a live form sends itself a moment after a change.
const props = defineProps<{ node: LayoutForm }>();
const hostProp = useHostProp();
const form = useForm(startingValues(props.node));
const element = useTemplateRef<HTMLFormElement>("element");
const sentToDialog = useFormSent();
const isConfirmed = ref(false);
const draft = useFormDraft();
let seenTarget: LayoutFormData | undefined;
let unanswered: { key: string; target: LayoutFormData; body: LayoutFormValues } | undefined;

function copyTarget(target: LayoutFormData): LayoutFormData {
  return { ...target, fixed: { ...target.fixed } };
}

function forget(): void {
  seenTarget = undefined;
  unanswered = undefined;
}

if (draft !== null) {
  watch(
    draft,
    (fields) => {
      if (fields === null) {
        return;
      }

      for (const [name, value] of Object.entries(fields)) {
        form[name] = value;
      }
    },
    { immediate: true },
  );
}
provideLayoutForm(form);

const LIVE_PAUSE_MS = 600;
const livePause = ref<ReturnType<typeof setTimeout>>();
const isTakingServerValues = ref(false);
onScopeDispose(() => clearTimeout(livePause.value));

// Values the server changed, such as a field Reset took back to its default, replace what the form holds; a value
// the viewer typed and the server refused is kept, since the server's value did not change.
watch(
  () => JSON.stringify(startingValues(props.node)),
  () => {
    isTakingServerValues.value = true;
    forget();
    form.defaults(startingValues(props.node));
    form.reset();
    void nextTick(() => {
      isTakingServerValues.value = false;
    });
  },
);

watch(
  () => JSON.stringify(form.data()),
  () => {
    if (isTakingServerValues.value) return;

    const hadUnansweredPost = unanswered !== undefined;
    unanswered = undefined;
    const target = props.node.form;
    if (target?.holdsSeen && (seenTarget === undefined || hadUnansweredPost)) {
      seenTarget = copyTarget(target);
    }

    if (props.node.style === "live") {
      clearTimeout(livePause.value);
      livePause.value = setTimeout(send, LIVE_PAUSE_MS);
    }
  },
  { flush: "sync" },
);

function send(): void {
  const declared = unanswered?.target ?? seenTarget ?? props.node.form;
  if (form.processing) return;

  const target = copyTarget(declared);
  if (target.confirmation !== undefined && !window.confirm(target.confirmation)) return;

  const body = unanswered?.body ?? { ...form.data(), ...target.fixed };
  if (target.isKeyed && unanswered === undefined) {
    unanswered = { key: crypto.randomUUID(), target, body };
  }

  const sent = unanswered;
  function answered(): void {
    if (unanswered === sent) forget();
  }

  form.transform(() => body);
  form.submit(inertiaMethods[target.method], target.href, {
    only: [hostProp],
    preserveState: true,
    preserveScroll: true,
    headers: sent ? { "Idempotency-Key": sent.key } : {},
    ...formSendingHooks(),
    onSuccess: () => {
      answered();
      sentToDialog();
      isConfirmed.value = target.confirmed !== undefined;
    },
    onError: () => {
      answered();
      void nextTick(() =>
        element.value
          ?.querySelector<HTMLElement>('[aria-invalid="true"]')
          ?.focus(),
      );
    },
    onNetworkError: () => target.isKeyed ? false : undefined,
    onHttpException: () => target.isKeyed ? false : undefined,
  });
}

</script>

<template>
  <form
    ref="element"
    :data-layout-form="node.style"
    class="flex gap-3"
    :class="
      node.style === 'inline' ? 'flex-row flex-wrap items-end' : 'flex-col'
    "
    @submit.prevent="send"
  >
    <FormErrors :errors="form.errors" />
    <template v-for="child in node.children" :key="child.key">
      <ComponentView :node="child" />
    </template>
  </form>
  <template v-if="isConfirmed && node.form.confirmed !== undefined">
    <LayoutConfirmation
      :text="node.form.confirmed"
      :undo="node.form.undo"
      @close="isConfirmed = false"
    />
  </template>
</template>
