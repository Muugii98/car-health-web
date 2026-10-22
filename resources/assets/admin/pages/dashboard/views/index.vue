<template>
    <div class="ch-page">
        <h3 class="ch-title">Хянах самбар</h3>
        <Spin fix v-if="loading"></Spin>
        <Row :gutter="16" class="ch-stats">
            <Col :xs="24" :sm="12" :lg="6" v-for="card in cards" :key="card.label">
                <Card :bordered="false" class="ch-stat">
                    <div class="ch-stat-value" :style="{color: card.color}">{{ card.value }}</div>
                    <div class="ch-stat-label">{{ card.label }}</div>
                </Card>
            </Col>
        </Row>
        <Card :bordered="false" class="ch-card">
            <p slot="title">Сүүлийн идэвхтэй захиалгууд</p>
            <router-link slot="extra" to="/orders/placed">Бүгдийг харах</router-link>
            <Table :columns="columns" :data="d.recent_orders || []" :no-data-text="'Идэвхтэй захиалга алга'"></Table>
        </Card>

        <Card :bordered="false" class="ch-card ch-report">
            <p slot="title">Дэлгүүрийн тайлан</p>
            <div class="ch-report-filter">
                <ButtonGroup size="small">
                    <Button v-for="p in presets" :key="p.key" :type="preset === p.key ? 'primary' : 'default'"
                            @click="setPreset(p.key)">{{ p.label }}</Button>
                </ButtonGroup>
                <DatePicker type="daterange" :value="range" format="yyyy-MM-dd" placeholder="Огнооны завсар"
                            style="width: 240px" @on-change="onRange"></DatePicker>
                <Input v-model="search" search placeholder="Дэлгүүр хайх" style="width: 200px" />
                <Button icon="md-refresh" @click="loadReport">Шинэчлэх</Button>
            </div>
            <div class="ch-report-total" v-if="reportRows.length">
                <div v-for="t in reportTotals" :key="t.label">
                    <span>{{ t.label }}</span><b>{{ t.value }}</b>
                </div>
            </div>
            <Table :columns="reportColumns" :data="reportRows" :loading="reportLoading"
                   no-data-text="Дэлгүүр бүртгэгдээгүй байна"></Table>
        </Card>
    </div>
</template>

<script>
import {money, orderStatus, shopStatus, statusTag} from '../../common/format';

export default {
    name: 'dashboard',
    data() {
        return {
            loading: true,
            d: {},
            reportLoading: false,
            report: [],
            search: '',
            range: [],
            preset: 'all',
            presets: [
                {key: 'all', label: 'Бүгд'},
                {key: 'today', label: 'Өнөөдөр'},
                {key: 'week', label: '7 хоног'},
                {key: 'month', label: '30 хоног'},
            ],
            reportColumns: [
                {title: 'Дэлгүүр', key: 'name', minWidth: 160, fixed: 'left'},
                {title: 'Төлөв', key: 'status', width: 130, render: (h, p) => statusTag(h, shopStatus, p.row.status)},
                {title: 'Захиалга', key: 'orders_total', width: 100, sortable: true, align: 'right'},
                {title: 'Идэвхтэй', key: 'orders_active', width: 100, sortable: true, align: 'right'},
                {title: 'Хүргэгдсэн', key: 'orders_delivered', width: 110, sortable: true, align: 'right'},
                {title: 'Цуцлагдсан', key: 'orders_cancelled', width: 110, sortable: true, align: 'right'},
                {title: 'Борлуулалт', key: 'sales', width: 140, sortable: true, align: 'right', render: (h, p) => h('b', money(p.row.sales))},
                {title: 'Санал', key: 'offers_sent', width: 90, sortable: true, align: 'right'},
                {title: 'Сонгогдсон', key: 'offers_accepted', width: 110, sortable: true, align: 'right', render: (h, p) => h('span', p.row.offers_accepted + (p.row.offers_sent ? ' (' + Math.round(p.row.offers_accepted / p.row.offers_sent * 100) + '%)' : ''))},
                {title: 'Бараа', key: 'products_count', width: 90, sortable: true, align: 'right'},
                {title: 'Үнэлгээ', key: 'rating', width: 100, align: 'right', render: (h, p) => h('span', Number(p.row.rating).toFixed(1) + ' (' + p.row.rating_count + ')')},
            ],
            columns: [
                {title: 'Дугаар', key: 'no', width: 100},
                {title: 'Хүсэлт', key: 'part_title', minWidth: 160},
                {title: 'Дэлгүүр', key: 'shop_name', minWidth: 140},
                {title: 'Дүн', key: 'amount', width: 120, render: (h, p) => h('span', money(p.row.amount))},
                {title: 'Төлөв', key: 'status', width: 140, render: (h, p) => statusTag(h, orderStatus, p.row.status)},
                {title: 'Огноо', key: 'created_at', width: 160},
            ],
        };
    },
    computed: {
        reportRows() {
            const q = this.search.trim().toLowerCase();
            return this.report.filter((r) => !q || (r.name || '').toLowerCase().indexOf(q) >= 0);
        },
        reportTotals() {
            const sum = (key) => this.reportRows.reduce((t, r) => t + Number(r[key] || 0), 0);
            return [
                {label: 'Дэлгүүр', value: this.reportRows.length},
                {label: 'Захиалга', value: sum('orders_total')},
                {label: 'Идэвхтэй', value: sum('orders_active')},
                {label: 'Хүргэгдсэн', value: sum('orders_delivered')},
                {label: 'Цуцлагдсан', value: sum('orders_cancelled')},
                {label: 'Борлуулалт', value: money(sum('sales'))},
            ];
        },
        cards() {
            const d = this.d;
            return [
                {label: 'Идэвхтэй захиалга', value: d.active_orders || 0, color: '#ff5a00'},
                {label: 'Идэвхтэй захиалгын дүн', value: money(d.active_amount), color: '#141414'},
                {label: 'Дэлгүүр (хүлээгдэж буй: ' + (d.pending_shops || 0) + ')', value: d.shops || 0, color: '#2d8cf0'},
                {label: 'Нээлттэй хүсэлт', value: d.open_requests || 0, color: '#19be6b'},
            ];
        },
    },
    created() {
        axios.get('/admin/api/dashboard').then(({data}) => {
            this.d = data.data || {};
        }).finally(() => (this.loading = false));
        this.loadReport();
    },
    methods: {
        setPreset(key) {
            this.preset = key;
            const day = (n) => moment().subtract(n, 'days').format('YYYY-MM-DD');
            this.range = key === 'all' ? [] : [day({today: 0, week: 6, month: 29}[key]), day(0)];
            this.loadReport();
        },
        onRange(value) {
            this.range = value[0] ? value : [];
            this.preset = this.range.length ? '' : 'all';
            this.loadReport();
        },
        loadReport() {
            this.reportLoading = true;
            const [from, to] = this.range;
            axios.get('/admin/api/reports/shops', {params: {from, to}}).then(({data}) => {
                this.report = data.data || [];
            }).finally(() => (this.reportLoading = false));
        },
    },
};
</script>
