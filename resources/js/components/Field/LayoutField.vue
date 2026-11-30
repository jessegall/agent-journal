<script setup lang="ts">
import LayoutFieldForm from "@/components/layout/LayoutFieldForm.vue";
import LayoutFormField from "@/components/layout/LayoutFormField.vue";
import type { LayoutField } from "@/generated/types/core";
import { useLayoutForm } from "@/components/layout/layoutForm";

// A field of a declared layout: inside a form it edits that form's value, elsewhere it filters its own window. The
// server sends every field part with its binding.
defineProps<{ node: LayoutField }>();
const form = useLayoutForm();
</script>

<template>
  <template v-if="form !== null">
    <LayoutFormField :field="node.field" :form="form" :part="node" />
  </template>
  <template v-else>
    <LayoutFieldForm :field="node.field" :part="node" />
  </template>
</template>
