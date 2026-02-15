<template>
  <div class="about-page container page-container">

    <b-card class="mb-4">
      <h4 class="mb-3">درباره مدرسه</h4>
      <p v-html="about.description"></p>
    </b-card>

    <b-card class="mb-4">
      <h5 class="mb-3">امکانات مدرسه</h5>
      <ul>
        <li v-for="item in about.facilities" :key="item">
          {{ item }}
        </li>
      </ul>
    </b-card>

    <b-card>
      <h5 class="mb-3">اطلاعات تماس</h5>

      <p><b>تلفن:</b> {{ about.phone }}</p>
      <p><b>آدرس:</b> {{ about.address }}</p>
      <p><b>ایمیل:</b> {{ about.email }}</p>

    </b-card>

  </div>
</template>

<script>
export default {

  data(){
    return{
      about:{}
    }
  },

  created(){
    this.loadAbout();
  },

  methods:{
    async loadAbout(){

      // ===== MOCK =====
      this.about={
        description:`
          دبیرستان شهید بهشتی از مدارس باسابقه منطقه می‌باشد
          که با بهره‌گیری از کادر آموزشی مجرب در جهت رشد علمی و
          تربیتی دانش‌آموزان فعالیت می‌نماید.
        `,
        facilities:[
          "آزمایشگاه فیزیک",
          "کارگاه کامپیوتر",
          "کتابخانه",
          "سالن ورزشی"
        ],
        phone:"021-33445566",
        address:"تهران، خیابان پیروزی",
        email:"school@test.ir"
      };

    }
  }
}
</script>

<style scoped>
.about-page p{
  line-height:1.9;
}
</style>
