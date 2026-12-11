<template>
    <div class="ch-page">
        <h3 class="ch-title">Дэлгүүрүүдийн мэдээлэл</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <Select v-model="status" clearable placeholder="Төлөвөөр шүүх" style="width: 200px" @on-change="load">
                    <Option v-for="(s, key) in statuses" :key="key" :value="key">{{ s.text }}</Option>
                </Select>
                <div>
                    <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
                    <Button type="primary" icon="md-add" @click="openForm(null)">Дэлгүүр нэмэх</Button>
                </div>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Дэлгүүр бүртгэгдээгүй байна"></Table>
        </Card>
        <shop-form v-model="formOpen" :shop-id="formId" @saved="load"></shop-form>
    </div>
</template>

<script>
import {bankText, shopStatus, statusTag} from '../../common/format';
import ShopForm from './ShopForm.vue';

export default {
    name: 'shops',
    components: {ShopForm},
    data() {
        return {
            loading: false,
            formOpen: false,
            formId: null,
            status: '',
            rows: [],
            statuses: shopStatus,
            columns: [
                {title: 'Дэлгүүр', key: 'name', minWidth: 160},
                {title: 'Дүүрэг', key: 'district', width: 130},
                {title: 'Хаяг', key: 'address', minWidth: 180},
                {title: 'Холбогдох', key: 'contact_name', minWidth: 140, render: (h, p) => h('span', [p.row.contact_name, p.row.contact_phone].filter(Boolean).join(' · '))},
                {title: 'Үнэлгээ', key: 'rating', width: 110, render: (h, p) => h('span', Number(p.row.rating).toFixed(1) + ' (' + p.row.rating_count + ')')},
                {title: 'Бараа', key: 'products_count', width: 90},
                {title: 'Идэвхтэй захиалга', key: 'active_orders', width: 150},
                {title: 'Төлөв', key: 'status', width: 140, render: (h, p) => statusTag(h, shopStatus, p.row.status)},
                {title: 'Нэвтрэх утас', key: 'owner_login', width: 120},
                {
                    title: 'Данс', key: 'bank_account', minWidth: 200,
                    render: (h, p) => h('div', [
                        h('span', bankText(p.row.bank_name, p.row.bank_account, p.row.bank_account_name)),
                        p.row.pending_bank_requests > 0
                            ? h('Tag', {props: {color: 'orange'}, style: {marginLeft: '6px'}}, 'Солих хүсэлттэй') : null,
                    ]),
                },
                {title: 'Бүртгүүлсэн', key: 'created_at', width: 160},
                {
                    title: 'Үйлдэл', key: 'action', width: 110, align: 'center', fixed: 'right',
                    render: (h, p) => h('Button', {
                        props: {size: 'small', type: 'primary', ghost: true, icon: 'md-create'},
                        on: {click: () => this.openForm(p.row.id)},
                    }, 'Засах'),
                },
            ],
        };
    },
    created() {
        this.load();
    },
    methods: {
        openForm(id) {
            this.formId = id;
            this.formOpen = true;
        },
        load() {
            this.loading = true;
            axios.get('/admin/api/shops', {params: {status: this.status || undefined}}).then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
