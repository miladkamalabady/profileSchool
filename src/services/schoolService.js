import axios from "axios";
import config from "@/config";

import overviewMock from "@/mock/overview";
import staffMock from "@/mock/staff";
import activitiesMock from "@/mock/activities";

export default {

  async getOverview(id){
    if(config.USE_MOCK){
      return Promise.resolve(overviewMock);
    }
    const {data}=await axios.get(`${config.API_BASE}/schools/${id}/overview`);
    return data;
  },

  async getStaff(id){
    if(config.USE_MOCK){
      return Promise.resolve(staffMock);
    }
    const {data}=await axios.get(`${config.API_BASE}/schools/${id}/staff`);
    return data;
  },

  async getActivities(id){
    if(config.USE_MOCK){
      return Promise.resolve(activitiesMock);
    }
    const {data}=await axios.get(`${config.API_BASE}/schools/${id}/activities`);
    return data;
  }

};
