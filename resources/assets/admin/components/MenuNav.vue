<template>
    <ul class="ch-nav">
        <li v-for="item in items" :key="item.id" :class="{'has-children': hasChildren(item), 'flyout-parent': hasFlyout(item), 'accordion-parent': hasAccordion(item), open: isOpen(item)}">
            <a v-if="hasAccordion(item)" href="javascript:void(0)" class="ch-nav-parent"
               :class="{active: isActive(item)}" @click="toggle(item)">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ item.title }}</span>
                <i class="ti-angle-down ch-nav-arrow"></i>
            </a>
            <a v-else-if="hasFlyout(item)" href="javascript:void(0)" class="ch-nav-parent"
               :class="{active: isActive(item)}" @click="toggle(item)">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ item.title }}</span>
                <i class="ti-angle-right ch-nav-arrow"></i>
            </a>
            <router-link v-else-if="hasChildren(item)" :to="target(item)" class="ch-nav-parent"
                         :class="{active: $route.path.indexOf('/p/'+item.id) === 0}">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ item.title }}</span>
            </router-link>
            <a v-else-if="item.link_to === 'link'" :href="item.url" target="_blank">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ title(item) }}</span>
            </a>
            <router-link v-else :to="target(item)">
                <i v-if="item.icon" :class="item.icon"></i>
                <span>{{ title(item) }}</span>
            </router-link>

            <ul v-if="hasFlyout(item) || hasAccordion(item)" v-show="!hasAccordion(item) || isOpen(item)" class="ch-subnav">
                <li v-for="child in visible(item.children)" :key="child.id">
                    <router-link :to="target(child, item)"><span>{{ title(child) }}</span></router-link>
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
            // Дэлгүүр / засварын газар (role 3 | 5) нэвтэрсэн бол зөвхөн хянах самбар
            isShop: !!(window.init && window.init.isShop),
            menu: window.init.menu || [],
            permissions: (window.init.permissions && window.init.permissions.permissions) || {},
            cruds: window.init.cruds || [],
            opened: {},
        };
    },
    computed: {
        items() {
            if (this.isShop) {
                return [{
                    id: 'shop-dashboard',
                    title: 'Хянах самбар',
                    icon: 'isax isax-chart-2',
                    url: '/dashboard',
                    link_to: 'router-link',
                }];
            }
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
        // Дэд зүйл: Lambda page хуудас нь /p/<parent>/<child> маршрутыг хүлээдэг.
        // Зөвхөн /p/<child> өгвөл menuIndex олдохгүй, хуудас хоосон үлдэнэ.
        target(item, parent) {
            if (item.link_to === "router-link") return item.url;
            return parent ? `/p/${parent.id}/${item.id}` : `/p/${item.id}`;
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
        // Lambda-ийн `noAction` эцэг (ж. Машины мэдээлэл): дэд цэс гаргахгүй,
        // /p/<id> хуудсыг шууд нээж, тэр хуудасны хажуугийн дэд жагсаалтыг харуулна.
        // Router-link эцэг (ж. Захиалга): хуучин шигээ доошоо задалж харуулна.
        // Бусад дэд цэстэй зүйл: хажууд дэд цэс гарна.
        isDirectParent(item) {
            return item.link_to === "noAction";
        },
        hasFlyout(item) {
            return this.hasChildren(item) && !this.isDirectParent(item) && !this.hasAccordion(item);
        },
        hasAccordion(item) {
            return this.hasChildren(item) && !this.isDirectParent(item) && item.link_to === "router-link";
        },
        isActive(item) {
            return !!item.url && this.$route.path.indexOf(item.url) === 0;
        },
        isOpen(item) {
            return this.opened[item.id] !== undefined ? this.opened[item.id] : this.isActive(item);
        },
        toggle(item) {
            const sidebar = this.$el.closest(".sidebar");
            if (sidebar && sidebar.classList.contains("collapsed") && this.hasAccordion(item)) {
                // Хураангуй үед доошоо задрах дэд цэс харагдахгүй тул эхний дэд хуудас руу шилжүүлнэ
                this.$router.push(this.target(this.visible(item.children)[0], item)).catch(() => {});
                return;
            }
            // Accordion: нээж/хаана. Flyout: хажууд гардаг дэд цэсийг нээж/хаана (hover-ээр бас нээгдэнэ).
            this.$set(this.opened, item.id, !this.isOpen(item));
        },
    },
};
</script>
