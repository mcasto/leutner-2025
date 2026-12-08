<template>
  <div class="categories-admin">
    <div class="text-h5 q-mb-sm">Article Categories</div>
    <div class="text-body2 text-grey-8 q-mb-md">
      This order is used for the categories under Media &rsaquo; Articles in the
      site menu.
    </div>

    <q-card flat bordered>
      <q-inner-loading :showing="loading" />
      <q-list separator>
        <q-item v-for="(category, index) in categories" :key="category.id">
          <q-item-section avatar class="text-grey-7">{{ index + 1 }}</q-item-section>
          <q-item-section>
            <q-item-label>{{ category.label }}</q-item-label>
          </q-item-section>
          <q-item-section side>
            <div class="row no-wrap">
              <q-btn
                flat
                round
                dense
                icon="mdi-arrow-up"
                :disable="index === 0 || saving"
                @click="move(index, -1)"
              >
                <q-tooltip>Move up</q-tooltip>
              </q-btn>
              <q-btn
                flat
                round
                dense
                icon="mdi-arrow-down"
                :disable="index === categories.length - 1 || saving"
                @click="move(index, 1)"
              >
                <q-tooltip>Move down</q-tooltip>
              </q-btn>
            </div>
          </q-item-section>
        </q-item>
        <q-item v-if="!loading && categories.length === 0">
          <q-item-section class="text-grey-7">No categories.</q-item-section>
        </q-item>
      </q-list>
    </q-card>

    <div class="row q-gutter-sm q-mt-md">
      <q-btn
        color="primary"
        label="Save Order"
        :loading="saving"
        :disable="!changed"
        @click="save"
      />
      <q-btn flat label="Undo Changes" :disable="!changed || saving" @click="reset" />
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useQuasar } from "quasar";
import { useAdminAuth } from "src/composables/admin-auth";

const $q = useQuasar();
const { adminApi, errorMessage } = useAdminAuth();

const categories = ref([]);
const savedIds = ref([]); // the order as it is on the server
const loading = ref(false);
const saving = ref(false);

const changed = computed(
  () => categories.value.map(({ id }) => id).join() !== savedIds.value.join()
);

function setFromServer(list) {
  categories.value = list;
  savedIds.value = list.map(({ id }) => id);
}

function reset() {
  const byId = new Map(categories.value.map((c) => [c.id, c]));
  categories.value = savedIds.value.map((id) => byId.get(id));
}

function move(index, step) {
  const list = [...categories.value];
  const [category] = list.splice(index, 1);
  list.splice(index + step, 0, category);
  categories.value = list;
}

async function load() {
  loading.value = true;
  try {
    setFromServer((await adminApi("/article-categories").get().json()).categories);
  } catch (err) {
    $q.notify({ type: "negative", message: await errorMessage(err, "Could not load categories.") });
  } finally {
    loading.value = false;
  }
}

async function save() {
  saving.value = true;
  try {
    const data = await adminApi("/article-categories/order")
      .put({ ids: categories.value.map(({ id }) => id) })
      .json();
    setFromServer(data.categories);
    $q.notify({ type: "positive", message: data.message });
  } catch (err) {
    $q.notify({ type: "negative", message: await errorMessage(err, "Could not save the order.") });
  } finally {
    saving.value = false;
  }
}

load();
</script>

<style scoped>
.categories-admin {
  max-width: 560px;
}
</style>
