import Vuex from 'vuex'

Vue.use(Vuex)

export const store = new Vuex.Store({
    state: {
        user: window.init.user,
        lang: localStorage.getItem("lang") == null ? 'mn' : localStorage.getItem("lang"),
    },
    getters: {
        user: state => state.user,
        lang: state => state.lang
    },
    modules: {}
});
