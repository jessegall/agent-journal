SwitchCase renders the named slot that matches its value, in place of a v-if and v-else-if chain on one value.

## Use

- `<SwitchCase :value="state">` with one slot per case (`#connected`, `#checking`, `#failed`) and an optional `#default` for any value without a slot.
- It draws nothing of its own, so it has no preview. Each case's markup is a component of its own once it grows past a few lines.

Hand-written from resources/js/components/library/SwitchCase.vue.
