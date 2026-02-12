<template>
  <div class="admin-activities">

    <h4 class="mb-4">مدیریت فعالیت‌های مدرسه</h4>

    <!-- دکمه ایجاد فعالیت جدید -->
    <b-button
      variant="success"
      class="mb-3"
      @click="openModal()">
      ایجاد فعالیت جدید
    </b-button>

    <!-- جدول لیست فعالیت‌ها -->
    <b-table
      :items="activities"
      :fields="fields"
      responsive
      striped
      hover
      small
    >
      <template #cell(actions)="row">
        <b-button size="sm" variant="primary" @click="openModal(row.item)">
          ویرایش
        </b-button>
        <b-button size="sm" variant="danger" class="ml-1" @click="deleteActivity(row.item)">
          حذف
        </b-button>
      </template>
    </b-table>

    <!-- Modal ایجاد / ویرایش -->
    <b-modal
      ref="activityModal"
      title="فعالیت مدرسه"
      @hide="resetForm"
      ok-title="ذخیره"
      @ok="saveActivity"
    >
      <b-form @submit.stop.prevent>

        <b-form-group label="عنوان">
          <b-form-input v-model="form.title" required></b-form-input>
        </b-form-group>

        <b-form-group label="توضیح">
          <b-form-textarea v-model="form.description" rows="4" required></b-form-textarea>
        </b-form-group>

        <b-form-group label="تاریخ">
          <b-form-input type="date" v-model="form.date" required></b-form-input>
        </b-form-group>

        <b-form-group label="تصاویر">
          <b-form-file
            v-model="form.images"
            multiple
            accept="image/*"
          ></b-form-file>
        </b-form-group>

      </b-form>
    </b-modal>

  </div>
</template>

<script>
export default {
  data(){
    return{
      activities:[],
      fields:[
        { key:'title', label:'عنوان' },
        { key:'date', label:'تاریخ' },
        { key:'actions', label:'عملیات', sortable:false }
      ],
      form:{
        id:null,
        title:'',
        description:'',
        date:'',
        images:[]
      }
    }
  },

  created(){
    this.loadActivities();
  },

  methods:{

    async loadActivities(){
      // ===== MOCK API =====
      const mock=[
        { id:1, title:"اردوی فرهنگی موزه", date:"1404-10-15", description:"بازدید دانش‌آموزان پایه هشتم", images:[] },
        { id:2, title:"جشن دهه فجر", date:"1404-11-12", description:"اجرای سرود و مسابقه فرهنگی", images:[] }
      ];
      this.activities=mock;
    },

    openModal(activity=null){
      if(activity){
        this.form={...activity};
      }
      this.$refs.activityModal.show();
    },

    resetForm(){
      this.form={ id:null, title:'', description:'', date:'', images:[] };
    },

    saveActivity(){
      if(this.form.id){
        // ویرایش
        const idx = this.activities.findIndex(a=>a.id===this.form.id);
        this.activities.splice(idx,1,{...this.form});
      }else{
        // ایجاد جدید
        this.form.id = Date.now(); // mock id
        this.activities.push({...this.form});
      }
      this.$refs.activityModal.hide();
    },

    deleteActivity(act){
      if(confirm("آیا از حذف این فعالیت مطمئن هستید؟")){
        this.activities = this.activities.filter(a=>a.id!==act.id);
      }
    }

  }

}
</script>

<style scoped>
.admin-activities{
  max-width:900px;
  margin:auto;
}
</style>
