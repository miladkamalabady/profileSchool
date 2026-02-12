<template>
  <div>

    <!-- ===== خبر ویژه ===== -->
    <b-card v-if="featured" class="featured-news mb-4">

      <div class="featured-wrapper">

        <img :src="featured.image" class="featured-img">

        <div class="featured-content">
          <span class="badge badge-warning mb-2">این هفته در مدرسه</span>

          <h4>{{ featured.title }}</h4>

          <p class="summary">
            {{ featured.summary }}
          </p>

          <b-button
            variant="primary"
            :to="`/school/${schoolId}/news/${featured.id}`">
            مشاهده خبر
          </b-button>
        </div>

      </div>

    </b-card>


    <!-- ===== آخرین اخبار ===== -->
    <h5 class="mb-3">آخرین اخبار</h5>

    <b-row>
      <b-col md="4" v-for="item in news" :key="item.id">

        <b-card
          :img-src="item.image"
          img-top
          class="mb-4 news-card">

          <h6>{{ item.title }}</h6>

          <small class="text-muted">{{ item.date }}</small>

          <p class="mt-2">{{ item.summary }}</p>

          <b-button
            size="sm"
            variant="outline-primary"
            :to="`/school/${schoolId}/news/${item.id}`">
            ادامه
          </b-button>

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
      featured:null,
      news:[]
    }
  },

  created(){
    this.schoolId=this.$route.params.schoolId;
    this.loadData();
  },

  methods:{

    async loadData(){

      // ===== MOCK =====
      this.featured={
        id:1,
        title:"برگزاری جشن دهه فجر",
        summary:"مراسم با حضور دانش‌آموزان و اولیا برگزار شد.",
        image:"assets/img/22.jpg"
      };

      this.news=[
        {
          id:2,
          title:"مسابقات علمی",
          summary:"دانش‌آموزان مقام دوم منطقه را کسب کردند",
          date:"1404/11/02",
          image:"assets/img/22.jpg"
        },
        {
          id:3,
          title:"اردوی فرهنگی",
          summary:"بازدید از موزه دفاع مقدس",
          date:"1404/11/05",
          image:"/assets/img/22.jpg"
        },
        {
          id:4,
          title:"المپیاد ریاضی",
          summary:"شرکت دانش‌آموزان پایه نهم",
          date:"1404/11/08",
          image:"/assets/img/22.jpg"
        }
      ];

    }
  }
}
</script>

<style scoped>

.featured-wrapper{
  display:flex;
  gap:20px;
}

.featured-img{
  width:50%;
  object-fit:cover;
  border-radius:8px;
}

.featured-content{
  flex:1;
}

.summary{
  color:#555;
}

.news-card img{
  height:180px;
  object-fit:cover;
}

@media(max-width:768px){
  .featured-wrapper{
    flex-direction:column;
  }
  .featured-img{
    width:100%;
  }
}

</style>
