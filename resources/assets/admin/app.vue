<template>
    <div class="paper-theme aside-page">
        <sidebar class="with-text" :class="{ collapsed: sidebarCollapsed }">
            <div slot="brand" class="logo">
                <img src="/assets/lambda/images/logo.png" alt="Car Health" />
                <a class="sidebar-toggle" @click="toggleSidebar">
                    <i :class="sidebarCollapsed ? 'ti-angle-right' : 'ti-angle-left'"></i>
                </a>
            </div>

            <!--            <div class="nav-wrap" v-slimscroll="{height:'100vh-300',size:7,alwaysVisible: true,wheelStep:7,color:'#2C3A47'}">-->
            <menu-nav />
            <!--            </div>-->

            <div slot="aside-bottom">
                <ul>
                    <li v-if="this.$user.role === 2">
                        <router-link :to="`/p/11d19e3c-773e-6474-3e45-509c46e3d092`">
                            <i size="24px" class="isax isax-setting"></i>
                            <span>Тохиргоо</span>
                        </router-link>

                    </li>
                    <!--                    <li v-if="extra.userlist">
                        <router-link :to="`/module/agent`">
                            <i class="ti-user"></i>
                        </router-link>
                    </li>-->
                    <li>
                        <a @click="logoutModal = true">
                            <i class="ti-power-off"></i> <span>Гарах</span>
                        </a>
                    </li>
                </ul>
            </div>
        </sidebar>

        <main>
            <router-view :key="$route.path"></router-view>
        </main>

        <!-- Header-ийн (lambda UserControl) logout modal-тай ижил markup; style: scss/_modal.scss .logout-modal -->
        <Modal v-model="logoutModal" :closable="false" width="380" class="logout-modal">
            <p slot="header" style="display: none"></p>
            <div class="logout-modal-body">
                <div class="logout-icon">
                    <Icon type="md-power" />
                </div>
                <h3 class="logout-title">Системээс гарах уу?</h3>
                <p class="logout-desc">
                    Та одоо системээс гарах гэж байна.<br />Үргэлжлүүлэх үү?
                </p>
                <div class="logout-actions">
                    <button class="logout-btn cancel" @click="cancel()">Болих</button>
                    <button class="logout-btn confirm" @click="logout()">
                        <Icon type="md-power" />
                        Гарах
                    </button>
                </div>
            </div>
            <div slot="footer" style="display: none">
                <form action="/auth/logout"></form>
            </div>
        </Modal>
    </div>
</template>

<script>
import { loadLanguageAsync } from "./locale";
import MenuNav from "./components/MenuNav.vue";
export default {
    components: { MenuNav },
    created() {
        console.log(this.$route);
    },
    beforeMount() {
        // console.log(`this ascsdcjkdskjc ${this.selectedLang}`);
        if (
            this.selectedLang === "mn_MN" ||
            this.selectedLang === "en_US" ||
            this.selectedLang === "ko_KR"
        ) {
            loadLanguageAsync(this.selectedLang);
        } else {
            loadLanguageAsync("mn_MN");
        }
    },

    data() {
        return {
            selectedLang:
                localStorage.getItem("lang") == null ||
                localStorage.getItem("lang") == undefined
                    ? window.lambda.default_language
                    : localStorage.getItem("lang"),
            logoutModal: false,
            menu: window.init.menu,
            isShop: !!window.init.isShop,
            permissions: (window.init.permissions && window.init.permissions.permissions) || {},
            extra: (window.init.permissions && window.init.permissions.extra) || {},
            sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === '1',
        };
    },

    methods: {
        can(menu) {
            if (this.permissions[menu.id]) {
                if (this.permissions[menu.id].show) return true;
                else return false;
            } else return true;
        },

        // can_extra() {
        //     console.log(this.extra);
        //
        //     if (this.extra) {
        //         if (this.extra.moqup || this.extra.datasource || this.extra.chart || this.extra.userlist) {
        //             return true
        //         } else return false
        //     } else return false
        // },

        getTitle(item) {
            if (item.link_to === "crud") {
                let crudIndex = this.cruds.findIndex(
                    (crud) => crud.id === item.url
                );
                if (crudIndex >= 0) {
                    return this.cruds[crudIndex].title;
                } else {
                    return "";
                }
            } else {
                return item.title;
            }
        },

        checkActive(url) {
            let checkUrl = url.split("#");
            if (checkUrl.length > 1 && checkUrl[1] === this.$route.path) {
                return "active";
            }
        },

        logout() {
            axios.post("/auth/logout", {}).then((o) => {
                window.location = "/auth/login";
            });
        },

        cancel() {
            this.$data.logoutModal = false;
        },

        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
        },
    },
};
</script>
