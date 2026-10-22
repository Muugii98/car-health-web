<template>
    <div class="ch-page">
        <h3 class="ch-title">Дэлгүүрүүдийн мэдээлэл</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <Select v-model="status" clearable placeholder="Төлөвөөр шүүх" style="width: 200px" @on-change="load">
                    <Option v-for="(s, key) in statuses" :key="key" :value="key">{{ s.text }}</Option>
                </Select>
                <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Дэлгүүр бүртгэгдээгүй байна"></Table>
        </Card>
    </div>
</template>

<script>
import {shopStatus, statusTag} from '../../common/format';

export default {
    name: 'shops',
    data() {
        return {
            loading: false,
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
                {title: 'Бүртгүүлсэн', key: 'created_at', width: 160},
            ],
        };
    },
    created() {
        this.load();
    },
    methods: {
        load() {
            this.loading = true;
            axios.get('/admin/api/shops', {params: {status: this.status || undefined}}).then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
