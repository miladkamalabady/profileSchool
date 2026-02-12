<template>
  <b-modal id="editNews" title="ویرایش خبر" hide-footer>

    <b-form-group label="عنوان">
      <b-form-input v-model="local.title"/>
    </b-form-group>

    <b-form-group label="خلاصه">
      <b-form-textarea rows="2" v-model="local.summary"/>
    </b-form-group>

    <b-form-group label="متن خبر">
      <b-form-textarea rows="6" v-model="local.content"/>
    </b-form-group>

    <b-button variant="success" block @click="save">
      ذخیره تغییرات
    </b-button>

  </b-modal>
</template>

<script>
import service from "@/services/newsService";

export default {

  props: ["news"],

  data() {
    return {
      local: {}
    };
  },

  watch: {
    news: {
      immediate: true,
      handler(val) {
        if (val) this.local = { ...val };
      }
    }
  },

  mounted() {
    this.$root.$on("open-edit-news", () => {
      this.$bvModal.show("editNews");
    });
  },

  methods: {
    async save() {
      await service.update(this.local);
      this.$emit("saved");
      this.$bvModal.hide("editNews");
    }
  }
};
</script>
