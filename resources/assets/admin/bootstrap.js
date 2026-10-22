import axios from 'axios';
import iView from 'iview';
import moment from 'moment';
import _ from 'lodash';
import lang from 'iview/dist/locale/en-US';
import L from 'leaflet';
import 'leaflet-rotatedmarker';
import VueSlimScroll from "vue-slimscroll";

// if (!window.config.debug) {
axios.interceptors.request.use(function (config) {
    config.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    return config;
});
// }

window.Vue = Vue;
window.axios = axios;
window.L = L;
window._ = _;
window.moment = moment;
Vue.config.productionTip = false;
Vue.prototype.$http = axios;

Vue.use(iView);
iView.locale(lang);
Vue.use(VueSlimScroll)
