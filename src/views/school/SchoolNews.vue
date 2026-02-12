<template>
  <div class="container mt-4">

    <h3 class="mb-4">📚 صفحات مدرسه</h3>

    <b-card
      v-for="page in pages"
      :key="page.id"
      class="mb-3 page-card"
      @click="openPage(page.slug)"
    >
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-1">{{ page.title }}</h5>
          <small class="text-muted">
            دسته: {{ page.category }}
          </small>
        </div>

        <b-badge variant="primary">
          مشاهده
        </b-badge>
      </div>
    </b-card>

  </div>
</template>

<script>
import service from "@/services/schoolPageService";

export default {
  data() {
    return {
      pages: []
    };
  },

  async created() {
    const res = await service.getAll();
    if (res.status) {
      this.pages = res.data;
    }
  },

  methods: {
    openPage(slug) {
      this.$router.push("./news/" + slug);
    }
  }
};
</script>

<style scoped>
.page-card {
  cursor: pointer;
  transition: .2s;
}
.page-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 18px rgba(0,0,0,.12);
}
</style>
