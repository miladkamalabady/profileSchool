<template>
  <div class="hero" :style="bgStyle">
    <div class="overlay">
      <div class="text-center text-white py-5">
        <img :src="school.logo" class="logo mb-3" v-if="school.logo">
        <h2>{{school.name}}</h2>
        <p class="mb-1">{{school.level}} - {{school.gender}}</p>
        <small>{{school.studentsCount}} دانش آموز | {{school.classesCount}} کلاس</small>
      </div>
    </div>
  </div>
</template>

<script>
export default{
  props:["school"],
  computed:{
    bgStyle(){
      return {
        backgroundImage:`url(${this.school.coverImage})`
      }
    }
  }
}
</script>

<style scoped>
.hero{
  height:260px;
  background-size:cover;
  background-position:center;
  position:relative;
}
.overlay{
  background:linear-gradient(rgba(0,0,0,.5),rgba(0,0,0,.7));
  height:100%;
}
.logo{
  width:90px;
  height:90px;
  border-radius:50%;
  background:#fff;
  padding:5px;
}
</style>
