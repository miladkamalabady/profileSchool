<template>
  <div class="school-layout">

    <!-- ===== Header مدرسه ===== -->
    <!-- <div class="school-header">

      <div class="cover">
        <img :src="school.coverImage" class="cover-img"/>
      </div>

      <div class="school-info container">

        <div class="logo-box">
          <img :src="school.logo" class="school-logo">
        </div>

        <div class="text-info">
          <h2 class="school-name">{{ school.name }}</h2>
          <div class="school-meta">
            <span>مدیر: {{ school.principal }}</span>
            <span class="sep">|</span>
            <span>{{ school.phone }}</span>
          </div>
          <div class="school-address">
            {{ school.address }}
          </div>
        </div>

      </div>
    </div> -->

     <!-- ===== Tab Bar ===== -->
    <SchoolTabBar :schoolId="schoolId"/>

    <!-- ===== محتوای صفحات ===== -->
    <div class=" ">
      <router-view/>
    </div>

  </div>
</template>

<script>
import SchoolTabBar from "@/components/school/SchoolTabBar.vue";
export default {
components:{
    SchoolTabBar
  },
  data() {
    return {
      schoolId: null,

      // فعلاً Mock (بعداً از API می‌گیری)
      school: {
        name: "مدرسه خوارزمی",
        principal: "",
        phone: "021-82283189",
        address: "",
        logo: "",
        coverImage: ""
      }
    };
  },

  async created() {
    this.schoolId=this.$route.params.schoolId;
    this.loadSchool();
  },

  watch: {
    '$route.params.schoolId': {
      handler(val){
        this.schoolId = val;
        this.loadSchool();
      }
    }
  },

  methods: {

    // بعداً اینجا axios می‌گذاری
    async loadSchool() {

      // ---- MOCK API ----
      const mock = {
        name: "دبیرستان شهید بهشتی",
        principal: "آقای محمدی",
        phone: "021-33445566",
        address: "تهران، میدان فردوسی، خیابان فلاح پور، ساختمان باهنر",
        logo: "assets/img/avatars/image1.png",
        coverImage: "assets/img/22.jpg"
      };

      this.school = mock;

    }
  }
};
</script>

<style scoped>

.school-header{
  background:#f8f9fa;
  margin-bottom:0;
}

.cover{
  height:220px;
  overflow:hidden;
  position:relative;
}

.cover-img{
  width:100%;
  height:100%;
  object-fit:cover;
}

.school-info{
  display:flex;
  align-items:center;
  padding-bottom:15px;
}

.logo-box{
  background:#fff;
  padding:8px;
  border-radius:12px;
  box-shadow:0 4px 10px rgba(0,0,0,0.15);
}

.school-logo{
  width:110px;
  height:110px;
  object-fit:cover;
}

.text-info{
  margin-right:20px;
}

.school-name{
  font-weight:bold;
  margin-bottom:5px;
}

.school-meta{
  color:#555;
  font-size:14px;
}

.sep{
  margin:0 8px;
}

.school-address{
  font-size:13px;
  color:#666;
  margin-top:4px;
}

.school-nav{
  margin-bottom:20px;
}

.page-container{
  min-height:500px;
}

@media(max-width:768px){

  .school-info{
    flex-direction:column;
    align-items:flex-start;
    margin-top:-40px;
  }

  .text-info{
    margin-right:0;
    margin-top:10px;
  }

  .school-logo{
    width:80px;
    height:80px;
  }

}
</style>
