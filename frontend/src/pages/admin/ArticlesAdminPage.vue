<template>
  <div>
    <div class="row items-center q-mb-md">
      <div class="text-h5">Articles</div>
      <q-space />
      <q-btn color="primary" icon="mdi-file-import" label="Import" to="/admin/articles/import" />
    </div>

    <q-table
      :rows="articles"
      :columns="columns"
      row-key="id"
      :filter="filter"
      :loading="loading"
      :pagination="{ rowsPerPage: 25, sortBy: 'date', descending: true }"
      :rows-per-page-options="[25, 50, 100, 0]"
      flat
      bordered
    >
      <template #top-right>
        <q-input v-model="filter" dense outlined debounce="200" placeholder="Search" clearable>
          <template #prepend><q-icon name="mdi-magnify" /></template>
        </q-input>
      </template>

      <template #body-cell-label="props">
        <q-td :props="props" class="title-cell">
          <div>{{ props.row.label }}</div>
          <div class="text-caption text-grey-7">
            {{ props.row.id }}
            <q-badge v-if="!props.row.has_body" color="grey-6" class="q-ml-xs">no body</q-badge>
          </div>
        </q-td>
      </template>

      <template #body-cell-categories="props">
        <q-td :props="props">
          <q-chip
            v-for="category in props.row.categories"
            :key="category.id"
            dense
            size="sm"
            :label="category.label"
          />
        </q-td>
      </template>

      <template #body-cell-actions="props">
        <q-td :props="props" class="text-no-wrap">
          <q-btn
            flat
            round
            dense
            icon="mdi-pencil"
            :to="`/admin/articles/edit/${props.row.id}`"
          >
            <q-tooltip>Edit</q-tooltip>
          </q-btn>
          <q-btn
            flat
            round
            dense
            color="negative"
            icon="mdi-delete"
            :loading="deleting === props.row.id"
            @click="confirmDelete(props.row)"
          >
            <q-tooltip>Delete</q-tooltip>
          </q-btn>
        </q-td>
      </template>
    </q-table>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { useQuasar } from "quasar";
import { useAdminAuth } from "src/composables/admin-auth";

const $q = useQuasar();
const { adminApi, errorMessage } = useAdminAuth();

const articles = ref([]);
const loading = ref(true);
const deleting = ref(null);
const filter = ref("");

const columns = [
  { name: "label", label: "Title", field: "label", align: "left", sortable: true },
  { name: "date", label: "Date", field: "date", align: "left", sortable: true },
  { name: "folder", label: "Source", field: "folder", align: "left", sortable: true },
  {
    name: "categories",
    label: "Categories",
    // a plain-text field so the search box matches category names too
    field: (row) => row.categories.map((c) => c.label).join(", "),
    align: "left",
  },
  { name: "actions", label: "", field: "id", align: "right" },
];

async function load() {
  loading.value = true;
  try {
    articles.value = (await adminApi("/articles").get().json()).articles;
  } catch (err) {
    notifyError(await errorMessage(err, "Could not load articles."));
  } finally {
    loading.value = false;
  }
}

function confirmDelete(article) {
  $q.dialog({
    title: "Delete article?",
    message: `“${article.label}” will be removed from the site, along with its text and any uploaded images. This can't be undone.`,
    cancel: true,
    persistent: true,
    ok: { label: "Delete", color: "negative", flat: true },
  }).onOk(() => remove(article));
}

async function remove(article) {
  deleting.value = article.id;
  try {
    const data = await adminApi(`/articles/${encodeURIComponent(article.id)}`).delete().json();
    articles.value = articles.value.filter((a) => a.id !== article.id);
    $q.notify({ type: "positive", message: data.message });
  } catch (err) {
    notifyError(await errorMessage(err, "Delete failed."));
  } finally {
    deleting.value = null;
  }
}

function notifyError(message) {
  $q.notify({ type: "negative", message });
}

load();
</script>

<style scoped>
.title-cell {
  white-space: normal;
  min-width: 260px;
}
</style>
