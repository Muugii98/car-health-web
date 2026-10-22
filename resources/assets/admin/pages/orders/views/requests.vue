<template>
    <div class="ch-page">
        <h3 class="ch-title">Идэвхтэй — санал авч буй хүсэлтүүд</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <span></span>
                <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Санал авч буй хүсэлт алга"></Table>
        </Card>
        <request-detail v-model="detailOpen" :request-id="detailId"></request-detail>
    </div>
</template>

<script>
import RequestDetail from './RequestDetail.vue';

const conditions = {any: 'Аль ч', new: 'Шинэ', used: 'Хуучин'};

export default {
    name: 'requests',
    components: {RequestDetail},
    data() {
        return {
            loading: false,
            detailOpen: false,
            detailId: null,
            rows: [],
            columns: [
                {title: 'ID', key: 'id', width: 80},
                {title: 'Хүсэлт', key: 'title', minWidth: 180},
                {title: 'Хэрэглэгч', key: 'customer_login', minWidth: 130, render: (h, p) => h('span', p.row.customer_name || p.row.customer_login)},
                {title: 'Байрлал', key: 'position', width: 130},
                {title: 'Нөхцөл', key: 'condition', width: 100, render: (h, p) => h('span', conditions[p.row.condition] || p.row.condition)},
                {title: 'Хаяг', key: 'location', minWidth: 140},
                {title: 'Ирсэн санал', key: 'offers_count', width: 120, render: (h, p) => h('Tag', {props: {color: p.row.offers_count ? 'orange' : 'default'}}, String(p.row.offers_count))},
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
            axios.get('/admin/api/requests').then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
