import {i18n} from './locale';
import "./bootstrap"
import router from './router'
import { store } from './store/store';
import App from './app.vue';
import * as VueGoogleMaps from "gmap-vue";
// import CKEditor from '@ckeditor/ckeditor5-vue2';

Vue.prototype.$init = window.init;
Vue.prototype.$user = window.init.user;


// Vue.use(CKEditor);
Vue.config.productionTip = false;

Vue.use(VueGoogleMaps, {
    load: {
        key: "AIzaSyCsHJehlu0EIW1xYTaOrNHcd5nO86CiIGw",
        libraries: "places"
    }
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker
        .register('/service-worker-cache.js')
        .then(() => {
            console.log('Service Worker Registered')
        })
}

new Vue({
    components: {
        App
    },
    store,
    router,
    i18n,
    render: h => h(App)
}).$mount('#app');
