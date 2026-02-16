<template>
  <div class="news-detail container page-container" v-if="news">

    <!-- عنوان -->
    <h3 class="mb-2">{{ news.title }}</h3>

    <div class="text-muted mb-3">
      تاریخ انتشار: {{ news.date }}
    </div>

    <!-- گالری تصاویر -->
    <b-carousel
      v-if="news.images && news.images.length"
      controls
      indicators
      background="#ababab"
      :interval="3000"
      img-width="1024"
      img-height="480"
      class="mb-4">

      <b-carousel-slide
        v-for="(img,i) in news.images"
        :key="i"
        :img-src="img">
      </b-carousel-slide>

    </b-carousel>

    <!-- متن خبر -->
    <b-card>
      <div v-html="news.content" class="news-content"></div>
    </b-card>

    <!-- دکمه بازگشت -->
    <b-button
      variant="outline-secondary"
      class="mt-3"
      @click="$router.go(-1)">
      بازگشت
    </b-button>

  </div>

  <div v-else class="text-center mt-5">
    <b-spinner label="Loading..."></b-spinner>
  </div>
</template>

<script>
export default {

  data(){
    return{
      schoolId:null,
      newsId:null,
      news:null
    }
  },

  created(){
    this.schoolId=this.$route.params.schoolId;
    this.newsId=this.$route.params.id;
    this.loadNews();
  },

  watch:{
    '$route.params.id'(val){
      this.newsId=val;
      this.loadNews();
    }
  },

  methods:{

    async loadNews(){

      // ===== MOCK API =====
      const mock={
        id:this.newsId,
        title:"برگزاری جشن دهه فجر در مدرسه",
        date:"1404/11/12",
        images:[
          "/assets/img/im1.png",
          "/assets/img/im2.png",
          "/assets/img/im3.png"
        ],
        content:`
          <p>
          این مراسم با حضور دانش‌آموزان، اولیا و کادر آموزشی برگزار گردید.
          </p>

          <p>
          در برنامه‌ها سرود دانش‌آموزی، مسابقه فرهنگی و اهدای جوایز انجام شد.
          </p>

          <p>
          در پایان مدیر مدرسه از همکاری اولیا تقدیر کرد.
          </p>
        `
      };

      setTimeout(()=>{
        this.news=mock;
        document.title = this.news.title ;
      },500);

    }

  }
}
</script>

<style scoped>

.news-detail{
  max-width:900px;
  margin:auto;
}

.news-content{
  line-height:2;
  font-size:15px;
}

.carousel-item img{
  object-fit:cover;
}

</style>
