<template>
  <b-card>
    <h4 class="mb-4">ثبت اطلاعات مدرسه</h4>

    <b-form @submit.prevent="saveSchoolInfo">
      <b-form-group label="نام مدرسه">
        <b-form-input v-model="schoolInfoData.name" required />
      </b-form-group>

      <b-form-group label="نام مدیر">
        <b-form-input v-model="schoolInfoData.principal" required />
      </b-form-group>

      <b-form-group label="شماره تماس">
        <b-form-input v-model="schoolInfoData.phone" required />
      </b-form-group>

      <b-form-group label="آدرس مدرسه">
        <b-form-textarea v-model="schoolInfoData.address" rows="3" required />
      </b-form-group>

      <b-form-group label="آدرس لوگو">
        <b-form-input v-model="schoolInfoData.logo" />
      </b-form-group>

      <b-form-group label="آدرس تصویر اصلی">
        <b-form-input v-model="schoolInfoData.coverImage" />
      </b-form-group>

      <b-button type="submit" variant="success">ذخیره اطلاعات مدرسه</b-button>
    </b-form>
  </b-card>
</template>

<script>
import { schoolInfoData as defaultSchoolInfoData, SCHOOL_INFO_STORAGE_KEY } from "../../data/dataConst";

export default {
  data() {
    return {
      schoolInfoData: {
        ...defaultSchoolInfoData
      }
    };
  },
  created() {
    this.loadSchoolInfo();
  },
  methods: {
    loadSchoolInfo() {
      const storedSchoolInfo = localStorage.getItem(SCHOOL_INFO_STORAGE_KEY);
      if (!storedSchoolInfo) return;

      try {
        this.schoolInfoData = {
          ...defaultSchoolInfoData,
          ...JSON.parse(storedSchoolInfo)
        };
      } catch (error) {
        this.schoolInfoData = {
          ...defaultSchoolInfoData
        };
      }
    },
    saveSchoolInfo() {
      localStorage.setItem(SCHOOL_INFO_STORAGE_KEY, JSON.stringify(this.schoolInfoData));

      this.$bvToast.toast("اطلاعات مدرسه ذخیره شد", {
        title: "موفق",
        variant: "success",
        solid: true
      });
    }
  }
};
</script>
