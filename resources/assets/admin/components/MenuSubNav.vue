<template>
    <!-- Lambda-ийн /p/{бүлэг} хуудасны дэд цэсний самбартай (krud.css → .crud-page-body .v-nav) ижил харагдана -->
    <nav v-if="group" class="menu-sub-nav">
        <div class="menu-sub-nav-card">
            <h3 class="menu-sub-nav-header">{{ titleOf(group) }}</h3>
            <ul class="menu-sub-nav-body">
                <li v-for="item in items" :key="item.id">
                    <router-link :to="linkOf(item)">
                        <i v-if="item.icon" :class="item.icon"></i>
                        <span>{{ titleOf(item) }}</span>
                    </router-link>
                </li>
            </ul>
        </div>
    </nav>
</template>

<script>
// Custom (router-link) хуудас lambda цэсний бүлэгт (noAction) харьяалагдаж байвал тухайн бүлгийн
// дэд цэсүүдийг харуулна. Lambda зөвхөн өөрийн /p/... хуудсууд дээр энэ самбарыг зурдаг.
export default {
    data() {
        const init = window.init || {};
        return {
            menu: Array.isArray(init.menu) ? init.menu : [],
            cruds: init.cruds || [],
            permissions: (init.permissions && init.permissions.permissions) || {},
        };
    },

    computed: {
        group() {
            const path = this.$route.path;
            return this.menu.find(item =>
                item.link_to === "noAction"
                && Array.isArray(item.children)
                && item.children.some(c => c.link_to === "router-link" && c.url === path)
            ) || null;
        },

        items() {
            return this.group.children.filter(c =>
                (c.link_to === "router-link" || c.link_to === "crud") && this.can(c)
            );
        },
    },

    methods: {
        can(item) {
            return !!(this.permissions[item.id] && this.permissions[item.id].show);
        },

        linkOf(item) {
            return item.link_to === "router-link" ? item.url : `/p/${this.group.id}/${item.id}`;
        },

        // crud item-ийн гарчиг krud.title-аас ирдэг (lambda-ийн getTitle-тэй ижил)
        titleOf(item) {
            if (item.link_to === "crud") {
                const crud = this.cruds.find(c => c.id == item.url);
                return crud ? crud.title : "";
            }
            return item.title;
        },
    },
};
</script>

<style lang="scss">
.menu-sub-nav {
    flex-shrink: 0;
    margin-right: 20px;

    .menu-sub-nav-card {
        width: 250px;
        background: #ffffff;
        border-radius: 4px;
        box-shadow: rgba(221, 221, 221, 0.7) 0 0 8px 1px;
        overflow: hidden;
    }

    .menu-sub-nav-header {
        display: flex;
        align-items: center;
        height: 33px;
        margin: 0;
        padding: 0 20px;
        background-color: rgb(250, 250, 250);
        border-bottom: 1px solid rgb(238, 238, 238);
        font-size: 12px;
        font-weight: normal;
        text-transform: uppercase;
    }

    .menu-sub-nav-body {
        list-style: none;
        padding: 0;
        margin: 0;

        li a {
            display: flex;
            align-items: center;
            padding: 8px 20px;
            font-size: 13px;
            color: rgb(68, 68, 68);

            i {
                font-size: 13px;
                margin-right: 14px;
            }

            &:hover { background: #fafafa; }
            &.active { color: #0288D1; }
        }
    }
}
</style>
