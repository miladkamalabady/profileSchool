<template>
  <b-container>

    <b-card>
      <h4 class="mb-4">ثبت فعالیت جدید</h4>

      <b-form @submit.prevent="submit">

        <b-form-group label="عنوان">
          <b-form-input v-model="form.title" required/>
        </b-form-group>

        <b-form-group label="دسته">
          <b-form-select v-model="form.category" :options="categories"/>
        </b-form-group>

        <b-form-group label="توضیح کوتاه">
          <b-form-textarea v-model="form.summary" rows="2"/>
        </b-form-group>

        <b-form-group label="توضیح کامل">
          <b-form-textarea v-model="form.body" rows="5"/>
        </b-form-group>

        <b-form-group label="عکس‌ها">
          <input type="file" multiple @change="handleFiles">
        </b-form-group>

        <!-- پیش نمایش -->
        <div class="preview mb-3">
          <img v-for="(img,i) in previews" :key="i" :src="img">
        </div>

        <b-button type="submit" variant="success" :disabled="loading">
          {{loading?'در حال ثبت...':'ثبت فعالیت'}}
        </b-button>

      </b-form>
    </b-card>

  </b-container>
</template>

<script>
import axios from "axios";

export default{

  data(){
    return{
      loading:false,
      files:[],
      previews:[],
      categories:[
        {value:'آموزشی',text:'آموزشی'},
        {value:'پرورشی',text:'پرورشی'},
        {value:'فرهنگی',text:'فرهنگی'},
        {value:'ورزشی',text:'ورزشی'}
      ],
      form:{
        title:'',
        summary:'',
        body:'',
        category:'آموزشی',
        contentType:'Activity'
      }
    }
  },

  methods:{
    handleFiles(e){
      this.files=[...e.target.files];
      this.previews=[];

      this.files.forEach(file=>{
        const reader=new FileReader();
        reader.onload=r=>this.previews.push(r.target.result);
        reader.readAsDataURL(file);
      });
    },

    async submit(){
      try{
        this.loading=true;

        const fd=new FormData();

        Object.keys(this.form).forEach(k=>{
          fd.append(k,this.form[k]);
        });

        this.files.forEach(f=>{
          fd.append("images[]",f);
        });

        await axios.post("/api/contents/create",fd,{
          headers:{'Content-Type':'multipart/form-data'}
        });

        this.$bvToast.toast("ثبت شد",{
          title:"موفق",
          variant:"success",
          solid:true
        });

        this.$router.push("/admin/dashboard");

      }catch(e){
        this.$bvToast.toast("خطا در ثبت",{
          title:"خطا",
          variant:"danger",
          solid:true
        });
      }finally{
        this.loading=false;
      }
    }
  }
}
</script>

<style scoped>
.preview img{
  width:120px;
  height:90px;
  object-fit:cover;
  margin-left:8px;
  border-radius:6px;
}
</style>
