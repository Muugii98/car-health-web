import Router from "vue-router";

Vue.use(Router);

let base = "/";

if (location.pathname && location.pathname != "/") {
    base = location.pathname.split("/").slice(0, -1).join("/");
}

import Dashboard from "./pages/dashboard/views/index.vue";
import Orders from "./pages/orders/views/index.vue";
import Requests from "./pages/orders/views/requests.vue";
import Shops from "./pages/shops/views/index.vue";
import BankRequests from "./pages/bank-requests/views/index.vue";
import Users from "./pages/users/views/index.vue";

// SPA хуудас нэмэх: pages/<name>/views/index.vue үүсгээд энд бүртгэнэ.
let routes = [
    {path: "/", redirect: "/dashboard"},
    {path: "/dashboard", component: Dashboard},
    {path: "/orders", redirect: "/orders/requests"},
    {path: "/orders/requests", component: Requests},
    {path: "/orders/placed", component: Orders, props: {group: "placed"}},
    {path: "/orders/delivered", component: Orders, props: {group: "delivered"}},
    {path: "/orders/closed", component: Orders, props: {group: "closed"}},
    {path: "/shops", component: Shops},
    {path: "/bank-requests", component: BankRequests},
    {path: "/users", component: Users},
];

const router = new Router({
    base,
    routes,
    history: true,
    linkActiveClass: "active",
});

// Дэлгүүр / засварын газар (window.init.isShop) зөвхөн өөрийн хянах самбар харна
router.beforeEach((to, from, next) => {
    const isShop = window.init && window.init.isShop;
    if (isShop && to.path !== "/dashboard") {
        return next("/dashboard");
    }
    next();
});

export default router;
