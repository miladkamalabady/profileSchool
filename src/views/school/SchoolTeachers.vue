<template>
  <div class="teachers-page container page-container">

    <h4 class="mb-4">کادر آموزشی مدرسه</h4>

    <b-row>

      <b-col
        v-for="t in teachers"
        :key="t.id"
        cols="12"
        md="4"
        lg="3"
      >

        <b-card class="teacher-card mb-4 text-center">

          <div class="avatar-wrapper">
            <img :src="t.photo" class="teacher-photo">
          </div>

          <h5 class="mt-3 mb-1">{{ t.name }}</h5>

          <div class="role">
            {{ t.role }}
          </div>

          <div class="course">
            {{ t.course }}
          </div>

          <p class="bio mt-2">
            {{ t.bio }}
          </p>

        </b-card>

      </b-col>

    </b-row>

  </div>
</template>

<script>
export default {

  data(){
    return{
      schoolId:null,
      teachers:[]
    }
  },

  created(){
    this.schoolId=this.$route.params.schoolId;
    this.loadTeachers();
  },

  watch:{
    '$route.params.schoolId'(val){
      this.schoolId=val;
      this.loadTeachers();
    }
  },

  methods:{

    async loadTeachers(){

      // ===== MOCK API =====
      const mock=[
        {
          id:1,
          name:"آقای رضایی",
          role:"دبیر ریاضی",
          course:"پایه نهم",
          bio:"دارای 12 سال سابقه تدریس",
          photo:"/assets/img/avatars/image1.png"
        },
        {
          id:2,
          name:"خانم احمدی",
          role:"دبیر علوم",
          course:"پایه هشتم",
          bio:"کارشناس ارشد زیست‌شناسی",
          photo:"/assets/img/avatars/image2.png"
        },
        {
          id:3,
          name:"آقای کاظمی",
          role:"معاون آموزشی",
          course:"برنامه‌ریزی درسی",
          bio:"مسئول امور آموزشی مدرسه",
          photo:"/assets/img/avatars/image3.png"
        },
        {
          id:4,
          name:"خانم موسوی",
          role:"دبیر ادبیات",
          course:"پایه هفتم",
          bio:"علاقه‌مند به فعالیت‌های فرهنگی",
          photo:"/assets/img/avatars/image4.png"
        }
      ];

      setTimeout(()=>{
        this.teachers=mock;
      },400);

    }

  }
}
</script>

<style scoped>

.teacher-card{
  border-radius:14px;
  transition:all .25s;
}

.teacher-card:hover{
  transform:translateY(-6px);
  box-shadow:0 8px 20px rgba(0,0,0,0.15);
}

.avatar-wrapper{
  width:110px;
  height:110px;
  margin:auto;
  overflow:hidden;
  border-radius:50%;
  border:4px solid #f1f1f1;
}

.teacher-photo{
  width:100%;
  height:100%;
  object-fit:cover;
}

.role{
  font-weight:bold;
  color:#0d6efd;
}

.course{
  font-size:13px;
  color:#666;
}

.bio{
  font-size:13px;
  color:#555;
}

</style>
