<script setup lang="ts">
import { used } from '../shared/used';
const panels = import.meta.glob<{ default: unknown }>('../panels/Loaded*.vue');
</script>

<template>{{ used }}</template>
