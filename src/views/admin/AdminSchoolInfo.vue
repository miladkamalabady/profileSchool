<template>
  <b-card>
    <h4 class="mb-4">ثبت اطلاعات مدرسه</h4>

    <b-form @submit.prevent="saveSchoolInfo">
      <div v-for="section in formSections" :key="section.title" class="mb-4">
        <h5 class="mb-3">{{ section.title }}</h5>
        <b-row>
          <b-col v-for="field in section.fields" :key="field.key" cols="12" md="6" class="mb-2">
            <b-form-group :label="field.label" class="mb-0">
              <b-form-textarea v-if="field.type === 'textarea'" v-model="schoolInfoData[field.key]"
                :rows="field.rows || 3" :required="field.required || false" />
              <b-form-input v-else v-model="schoolInfoData[field.key]" :type="field.type || 'text'"
                :required="field.required || false" />
            </b-form-group>
          </b-col>
        </b-row>
      </div>

      <b-button type="submit" variant="success">ذخیره اطلاعات مدرسه</b-button>
    </b-form>
  </b-card>
</template>

<script>
import { schoolInfoData as defaultSchoolInfoData, SCHOOL_INFO_STORAGE_KEY } from "../../data/dataConst";
const formSections = [
  {
    title: "اطلاعات پایه",
    fields: [
      { key: "schoolId", label: "کد مدرسه", required: true },
      { key: "name", label: "نام مدرسه", required: true },
      { key: "principal", label: "نام مدیر", required: true },
      { key: "spaceCode", label: "کد فضا" },
      { key: "administrationType", label: "نوع اداره" },
      { key: "operationYear", label: "سال بهره‌برداری" },
      { key: "studentCount", label: "تعداد دانش‌آموزان" },
      { key: "teacherCount", label: "تعداد پرسنل" },
      { key: "parents", label: "تعداد انجمن" },
      { key: "coverImage", label: "آدرس تصویر اصلی" }
    ]
  },
  {
    title: "موقعیت و نشانی",
    fields: [
      { key: "province", label: "استان" },
      { key: "county", label: "شهرستان" },
      { key: "city", label: "شهر" },
      { key: "village", label: "روستا" },
      { key: "educationDistrict", label: "منطقه آموزشی" },
      { key: "settlementType", label: "نوع استقرار" },
      { key: "latitude", label: "عرض جغرافیایی" },
      { key: "longitude", label: "طول جغرافیایی" },
      { key: "address", label: "آدرس مدرسه", type: "textarea", rows: 3, required: true },
      { key: "postalCode", label: "کد پستی" },
      { key: "phone", label: "شماره تماس", required: true }
    ]
  },
  {
    title: "زیرساخت و فضاهای آموزشی",
    fields: [
      { key: "landArea", label: "مساحت زمین" },
      { key: "infrastructureArea", label: "مساحت زیربنا" },
      { key: "buildingCount", label: "تعداد ساختمان" },
      { key: "floorCount", label: "تعداد طبقات" },
      { key: "physicalClassCount", label: "تعداد کلاس فیزیکی" },
      { key: "smartClassCount", label: "تعداد کلاس هوشمند" },
      { key: "classArea", label: "مساحت هر کلاس" },
      { key: "greenSpaceArea", label: "مساحت فضای سبز" },
      { key: "administrativeArea", label: "مساحت اداری" },
      { key: "laboratoryArea", label: "مساحت آزمایشگاه" },
      { key: "workshopArea", label: "مساحت کارگاه" },
      { key: "computerSiteArea", label: "مساحت سایت کامپیوتر" },
      { key: "libraryArea", label: "مساحت کتابخانه" },
      { key: "prayerArea", label: "مساحت نمازخانه" },
      { key: "multiPurposeHallArea", label: "مساحت سالن چندمنظوره" },
      { key: "assemblyHallArea", label: "مساحت سالن اجتماعات" },
      { key: "audioVisualArea", label: "مساحت سمعی بصری" },
      { key: "counselingRoomArea", label: "مساحت اتاق مشاوره" },
      { key: "healthRoomArea", label: "مساحت اتاق بهداشت" },
      { key: "restroomArea", label: "مساحت سرویس بهداشتی" },
      { key: "pantryArea", label: "مساحت آبدارخانه" },
      { key: "buffetArea", label: "مساحت بوفه" },
      { key: "warehouseArea", label: "مساحت انبار" },
      { key: "engineRoomArea", label: "مساحت موتورخانه" },
      { key: "janitorArea", label: "مساحت اتاق سرایدار" },
      { key: "coveredParkingArea", label: "مساحت پارکینگ مسقف" }
    ]
  },
  {
    title: "تجهیزات و خدمات",
    fields: [
      { key: "coolingSystem", label: "سیستم سرمایشی" },
      { key: "heatingSystem", label: "سیستم گرمایشی" },
      { key: "internetStatus", label: "وضعیت اینترنت" },
      { key: "onlineEducationStatus", label: "وضعیت آموزش آنلاین", type: "textarea", rows: 2 },
      { key: "accountTitle", label: "عنوان حساب" }
    ]
  }
];
export default {
  data() {
    return {
      formSections,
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
