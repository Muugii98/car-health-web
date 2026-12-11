<template>
    <div class="ch-page">
        <h3 class="ch-title">{{ title }}</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <span v-if="group !== 'placed'"></span>
                <Select v-if="group === 'placed'" v-model="status" clearable placeholder="Төлөвөөр шүүх" style="width: 200px" @on-change="load">
                    <Option v-for="(s, key) in active" :key="key" :value="key">{{ s.text }}</Option>
                </Select>
                <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Захиалга алга"></Table>
        </Card>
        <order-detail v-model="detailOpen" :order-id="detailId"></order-detail>
    </div>
</template>

<script>
import {money, orderStatus, statusTag} from '../../common/format';
import OrderDetail from './OrderDetail.vue';

export default {
    name: 'orders',
    components: {OrderDetail},
    props: {
        group: {type: String, default: 'placed'},
    },
    data() {
        const {pending, paid, shipped, paid_by_user, confirmed_paid, disputed} = orderStatus;
        return {
            loading: false,
            detailOpen: false,
            detailId: null,
            status: '',
            rows: [],
            active: {pending, paid, shipped, paid_by_user, confirmed_paid, disputed},
            columns: [
                {title: 'Дугаар', key: 'no', width: 100},
                {title: 'Хүсэлт', key: 'part_title', minWidth: 160},
                {title: 'Хэрэглэгч', key: 'customer_login', minWidth: 130, render: (h, p) => h('span', p.row.customer_name || p.row.customer_login)},
                {title: 'Дэлгүүр', key: 'shop_name', minWidth: 140},
                {title: 'Дүн', key: 'amount', width: 120, render: (h, p) => h('span', money(p.row.amount))},
                {title: 'Хүргэлт', key: 'address_id', width: 100, render: (h, p) => h('span', p.row.address_id ? 'Хүргэлттэй' : 'Очиж авах')},
                {title: 'Төлбөр', key: 'payment_status', width: 110, render: (h, p) => h('span', p.row.payment_status === 'paid' ? 'Төлсөн' : 'Төлөөгүй')},
                {title: 'Төлөв', key: 'status', width: 140, render: (h, p) => statusTag(h, orderStatus, p.row.status)},
                {title: 'Огноо', key: 'created_at', width: 160},
                {
                    title: 'Үйлдэл', key: 'action', width: 130, align: 'center',
                    render: (h, p) => h('Button', {
                        props: {size: 'small', type: 'primary', ghost: true, icon: 'md-eye'},
                        on: {click: () => this.openDetail(p.row.id)},
                    }, 'Дэлгэрэнгүй'),
                },
            ],
        };
    },
    computed: {
        title() {
            return {placed: 'Захиалга өгөгдсөн', delivered: 'Хүргэгдсэн захиалгууд', closed: 'Цуцлагдсан захиалгууд'}[this.group];
        },
    },
    created() {
        this.load();
    },
    methods: {
        openDetail(id) {
            this.detailId = id;
            this.detailOpen = true;
        },
        load() {
            this.loading = true;
            axios.get('/admin/api/orders', {params: {group: this.group, status: this.status || undefined}}).then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
