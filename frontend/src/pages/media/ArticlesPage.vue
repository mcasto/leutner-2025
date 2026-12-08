<template>
  <q-page class="page-background q-pa-md">
    <template v-if="category">
      <div class="text-h5 q-mb-md">{{ category.label }}</div>
      <article-table
        :category="category"
        :key="`article-table-${category.id}`"
      ></article-table>
    </template>
  </q-page>
</template>

<script setup>
  // setup
  import { computed } from "vue";
  import { useRoute } from "vue-router";

  // store
  import { useStore } from "stores/store";
  const store = useStore();

  // components
  import ArticleTable from "src/components/ArticleTable.vue";

  // data
  const route = useRoute();

  // the category in the address, e.g. /media/articles/race
  const category = computed(() =>
    store.media.articleCategories.find(
      ({ slug }) => slug == route.params.category
    )
  );
</script>
