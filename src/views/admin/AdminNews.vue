<template>
  <div class="container mt-4">

    <h3 class="mb-4">مدیریت اخبار مدرسه</h3>

    <b-table :items="news" :fields="fields" striped hover>

      <template #cell(featured)="row">
        <b-form-checkbox
          :checked="row.item.featured"
          @change="toggleFeatured(row.item)"
        >
          این هفته در مدرسه
        </b-form-checkbox>
      </template>

      <template #cell(actions)="row">
        <b-button size="sm" variant="warning" @click="edit(row.item)">
          ویرایش
        </b-button>

        <b-button size="sm" variant="danger" @click="remove(row.item.id)">
          حذف
        </b-button>
      </template>

    </b-table>

    <edit-news-modal
      :news="selected"
      @saved="loadNews"
    />

  </div>
</template>

<script>
import service from "@/services/newsService";
import EditNewsModal from "./EditNewsModal.vue";

export default {

  components: { EditNewsModal },

  data() {
    return {
      news: [],
      selected: null,
      fields: [
        { key: "title", label: "عنوان" },
        { key: "created_at", label: "تاریخ" },
        { key: "featured", label: "ویژه هفته" },
        { key: "actions", label: "عملیات" }
      ]
    };
  },

  async created() {
    this.loadNews();
  },

  methods: {

    async loadNews() {
      const res = await service.getAll();
      this.news = res.data;
    },

    async remove(id) {
      if (!confirm("حذف شود؟")) return;
      await service.delete(id);
      this.loadNews();
    },

    edit(item) {
      this.selected = { ...item };
      this.$root.$emit("open-edit-news");
    },

    async toggleFeatured(item) {
      await service.setFeatured(item.id);
      this.loadNews();
    }
  }
};
</script>
