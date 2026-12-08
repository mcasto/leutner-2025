<template>
  <q-select
    :model-value="modelValue"
    :options="categories"
    option-value="id"
    option-label="label"
    emit-value
    map-options
    multiple
    use-chips
    label="Categories"
    hint="An article can be in more than one category"
    outlined
    @update:model-value="(value) => emit('update:modelValue', value ?? [])"
  >
    <template #option="{ itemProps, opt, selected, toggleOption }">
      <q-item v-bind="itemProps">
        <q-item-section side>
          <q-checkbox :model-value="selected" @update:model-value="toggleOption(opt)" />
        </q-item-section>
        <q-item-section>{{ opt.label }}</q-item-section>
      </q-item>
    </template>
  </q-select>
</template>

<script setup>
defineProps({
  modelValue: { type: Array, required: true },
  categories: { type: Array, required: true },
});

const emit = defineEmits(["update:modelValue"]);
</script>
