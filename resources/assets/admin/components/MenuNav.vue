<template>
    <ul class="ch-nav">
        <li v-for="item in items" :key="item.id" :class="{'has-children': hasChildren(item), open: isOpen(item)}">
            <a v-if="hasChildren(item)" href="javascript:void(0)" class="ch-nav-parent"
               :class="{active: isActive(item)}" @click="toggle(item)">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ item.title }}</span>
                <i class="ti-angle-down ch-nav-arrow"></i>
            </a>
            <a v-else-if="item.link_to === 'link'" :href="item.url" target="_blank">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ title(item) }}</span>
            </a>
            <router-link v-else :to="target(item)">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ title(item) }}</span>
            </router-link>

            <ul v-if="hasChildren(item)" v-show="isOpen(item)" class="ch-subnav">
                <li v-for="child in visible(item.children)" :key="child.id">
                    <router-link :to="target(child)"><span>{{ title(child) }}</span></router-link>
                </li>
            </ul>
        </li>
    </ul>
</template>

<script>
// Цэсийн схем (vb_schemas) дахь `children`-тэй зүйлсийг sub menu болгон харуулна.
// Эрх: roles.permissions.permissions[<id>].show
export default {
    name: "MenuNav",
    data() {
        return {
            menu: window.init.menu || [],
            permissions: (window.init.permissions && window.init.permissions.permissions) || {},
            cruds: window.init.cruds || [],
            opened: {},
        };
    },
    computed: {
        items() {
            // `children: []` (хоосон) бол энгийн зүйл; children байгаад нэг нь ч харагдахгүй бол нуух
            return this.visible(this.menu).filter(
                (item) => !(item.children && item.children.length) || this.visible(item.children).length
            );
        },
    },
    methods: {
        visible(list) {
            return (list || []).filter((m) => this.permissions[m.id] && this.permissions[m.id].show);
        },
        // lambda цэсийн хуучин зүйлс: router-link → url, бусад (page/crud) → /p/<id>
        target(item) {
            return item.link_to === "router-link" ? item.url : `/p/${item.id}`;
        },
        title(item) {
            if (item.link_to === "crud") {
                const crud = this.cruds.find((c) => c.id == item.url);
                return crud ? crud.title : "";
            }
            return item.title;
        },
        hasChildren(item) {
            return this.visible(item.children).length > 0;
        },
        isActive(item) {
            return !!item.url && this.$route.path.indexOf(item.url) === 0;
        },
        isOpen(item) {
            return this.opened[item.id] !== undefined ? this.opened[item.id] : this.isActive(item);
        },
        toggle(item) {
            const sidebar = this.$el.closest(".sidebar");
            if (sidebar && sidebar.classList.contains("collapsed")) {
                // Хураангуй үед sub menu харагдахгүй тул эхний хуудас руу шилжүүлнэ
                this.$router.push(this.visible(item.children)[0].url).catch(() => {});
                return;
            }
            this.$set(this.opened, item.id, !this.isOpen(item));
        },
    },
};
</script>
