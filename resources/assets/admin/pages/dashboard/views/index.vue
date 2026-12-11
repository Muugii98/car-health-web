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
        <!-- Сар бүрийн борлуулалт: энэ сар өмнөх сартай харьцуулагдана -->
        <Card :bordered="false" class="ch-card ch-month-card">
            <p slot="title">Борлуулалт — өмнөх сартай харьцуулалт</p>
            <div class="ch-month-cmp">
                <div v-for="c in monthCompare" :key="c.label">
                    <span>{{ c.label }}</span>
                    <b :class="c.cls">{{ c.value }}</b>
                </div>
            </div>
            <EChart :option="chartOption" :autoresize="true" class="ch-month-chart" />
        </Card>

        <!-- Дэлгүүр / засварын газарт эдгээр хүснэгт шаардлагагүй: зөвхөн өөрийн тоо,
             график, тайлан харна. Админд бүх дэлгүүрийн жагсаалт харагдана. -->
        <Card :bordered="false" class="ch-card" v-if="!d.is_shop">
            <p slot="title">Топ 10 дэлгүүр (борлуулалт)</p>
            <Table :columns="topColumns" :data="d.top_shops || []" no-data-text="Борлуулалт алга"></Table>
        </Card>

        <Card :bordered="false" class="ch-card" v-if="!d.is_shop">
            <p slot="title">Төлбөр орсон дэлгүүрүүд</p>
            <Table :columns="paidColumns" :data="d.paid_shops || []" no-data-text="Төлбөр орсон дэлгүүр алга"></Table>
        </Card>

        <Card :bordered="false" class="ch-card" v-if="!d.is_shop">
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
import EChart from '../../../components/EChart.vue';
import {use} from 'echarts/core';
import {BarChart} from 'echarts/charts';
import {GridComponent, TooltipComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';

// EChart.vue (components/EChart.vue) нь `echarts/core`-ийн `init`-ийг ашиглана.
// Графикт хэрэгтэй модулиудыг энд бүртгэнэ.
use([BarChart, GridComponent, TooltipComponent, CanvasRenderer]);

export default {
    name: 'dashboard',
    components: {EChart},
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
            // Топ 10 дэлгүүр — төлбөр орсон захиалгын нийлбэрээр
            topColumns: [
                {title: '№', key: 'rank', width: 60, render: (h, p) => h('span', p.index + 1)},
                {title: 'Дэлгүүр', key: 'name', minWidth: 160},
                {title: 'Захиалга', key: 'orders_count', width: 110, align: 'right'},
                {title: 'Борлуулалт', key: 'sales', width: 150, align: 'right', render: (h, p) => h('b', money(p.row.sales))},
                {title: 'Төлбөр орсон', key: 'paid_orders', width: 130, align: 'right'},
            ],
            // Төлбөр орсон дэлгүүрүүд
            paidColumns: [
                {title: 'Дэлгүүр', key: 'name', minWidth: 160},
                {title: 'Төлбөр орсон захиалга', key: 'paid_orders', width: 170, align: 'right'},
                {title: 'Дүн', key: 'sales', width: 150, align: 'right', render: (h, p) => h('b', money(p.row.sales))},
                {title: 'Сүүлд төлсөн огноо', key: 'last_paid_at', width: 170},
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
        // Сүүлийн 6 сарын борлуулалт (серверээс: d.monthly)
        monthly() {
            return this.d.monthly || [];
        },
        // Энэ сар, өмнөх сар, зөрүү, хувь
        monthCompare() {
            const rows = this.monthly;
            const cur = rows[rows.length - 1] || {sales: 0};
            const prev = rows[rows.length - 2] || {sales: 0};
            const diff = Number(cur.sales || 0) - Number(prev.sales || 0);
            const pct = Number(prev.sales) ? Math.round(diff / prev.sales * 100) : null;
            return [
                {label: 'Энэ сар', value: money(cur.sales), cls: ''},
                {label: 'Өмнөх сар', value: money(prev.sales), cls: ''},
                {
                    label: 'Зөрүү',
                    value: (diff > 0 ? '+' : diff < 0 ? '−' : '') + money(Math.abs(diff)),
                    cls: diff > 0 ? 'up' : diff < 0 ? 'down' : '',
                },
                {
                    label: 'Өөрчлөлт',
                    value: pct === null ? '—' : (pct > 0 ? '+' : pct < 0 ? '−' : '') + Math.abs(pct) + '%',
                    cls: pct === null ? '' : pct > 0 ? 'up' : pct < 0 ? 'down' : '',
                },
            ];
        },
        chartOption() {
            const rows = this.monthly;
            const last = rows.length - 1;
            return {
                grid: {left: 8, right: 16, top: 36, bottom: 8, containLabel: true},
                tooltip: {
                    trigger: 'axis',
                    formatter: (p) => `${p[0].axisValue}<br/>Борлуулалт: ${money(p[0].value)}`,
                },
                xAxis: {type: 'category', data: rows.map((r) => r.label), axisTick: {show: false}},
                yAxis: {
                    type: 'value',
                    axisLabel: {formatter: (v) => (v >= 1000 ? Math.round(v / 1000) + 'мян' : v)},
                },
                series: [{
                    type: 'bar',
                    barMaxWidth: 48,
                    data: rows.map((r, i) => ({
                        value: r.sales,
                        itemStyle: {color: i === last ? '#ff5a00' : '#c9ced6', borderRadius: [6, 6, 0, 0]},
                    })),
                    label: {
                        show: true,
                        position: 'top',
                        formatter: (p) => (p.value ? money(p.value) : ''),
                    },
                }],
            };
        },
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
            // Дэлгүүр / засварын газар: зөвхөн өөрийн тоо, дүн
            if (d.is_shop) {
                return [
                    {label: 'Идэвхтэй захиалга', value: d.active_orders || 0, color: '#ff5a00'},
                    {label: 'Идэвхтэй захиалгын дүн', value: money(d.active_amount), color: '#141414'},
                    {label: 'Хүргэгдсэн захиалга', value: d.delivered_orders || 0, color: '#2d8cf0'},
                    {label: 'Борлуулалт', value: money(d.sales), color: '#19be6b'},
                ];
            }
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
