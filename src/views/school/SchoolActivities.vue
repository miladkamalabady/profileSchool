<template>
  <div class="activities-page container page-container">

    <h4 class="mb-4">فعالیت‌های مدرسه</h4>

    <b-row>
      <b-col
        v-for="act in activities"
        :key="act.id"
        cols="12" md="6" lg="4"
        class="mb-4"
      >
        <b-card class="activity-card">

          <b-carousel
            v-if="act.images && act.images.length"
            controls
            indicators
            background="#ddd"
            :interval="3000"
            img-width="1024"
            img-height="480"
            class="mb-2"
          >
            <b-carousel-slide
              v-for="(img,i) in act.images"
              :key="i"
              :img-src="img"
            ></b-carousel-slide>
          </b-carousel>

          <h5>{{ act.title }}</h5>

          <small class="text-muted">{{ act.date }}</small>

          <p class="mt-2">{{ act.description }}</p>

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
      activities:[]
    }
  },

  created(){
    this.schoolId=this.$route.params.schoolId;
    this.loadActivities();
  },

  watch:{
    '$route.params.schoolId'(val){
      this.schoolId=val;
      this.loadActivities();
    }
  },

  methods:{

    async loadActivities(){

      // ===== MOCK API =====
      const mock=[
        {
          id:1,
          title:"اردوی فرهنگی موزه",
          date:"1404/10/15",
          description:"بازدید دانش‌آموزان پایه هشتم از موزه دفاع مقدس.",
          images:[
            "/assets/img/im1.png",
            "/assets/img/im2.png"
          ]
        },
        {
          id:2,
          title:"جشن دهه فجر",
          date:"1404/11/12",
          description:"اجرای سرود دانش‌آموزی و مسابقه فرهنگی.",
          images:[
            "/assets/img/im1.png",
            "/assets/img/im2.png",
            "/assets/img/im3.png"
          ]
        },
        {
          id:3,
          title:"مسابقه علمی ریاضی",
          date:"1404/11/20",
          description:"دانش‌آموزان پایه نهم مقام دوم منطقه را کسب کردند.",
          images:[
            "/assets/img/im4.png"
          ]
        }
      ];

      setTimeout(()=>{
        this.activities=mock;
      },400);

    }

  }
}
</script>

<style scoped>
.activity-card{
  border-radius:12px;
  transition:all .25s;
}

.activity-card:hover{
  transform:translateY(-4px);
  box-shadow:0 6px 18px rgba(0,0,0,0.15);
}

.activity-card h5{
  margin-top:10px;
}

.activity-card p{
  font-size:14px;
  line-height:1.7;
}

.activity-card small{
  font-size:12px;
}

</style>
