<template>
    <div class="ch-page">
        <h3 class="ch-title">Хэрэглэгчид</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <RadioGroup v-model="role" type="button" @on-change="load">
                    <Radio v-for="(r, key) in roles" :key="key" :label="key">{{ r.text }}</Radio>
                </RadioGroup>
                <Input v-model="q" clearable search placeholder="Хайх: нэр, утас, и-мэйл" style="width: 260px" @on-search="load" @on-enter="load"/>
                <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Хэрэглэгч алга"></Table>
        </Card>
    </div>
</template>

<script>
import {statusTag} from '../../common/format';

const roles = {
    '': {text: 'Бүгд', color: 'default'},
    2: {text: 'Хэрэглэгч', color: 'blue'},
    3: {text: 'Дэлгүүр', color: 'green'},
    5: {text: 'Засварын газар', color: 'cyan'},
    0: {text: 'Тодорхойгүй', color: 'default'},
};

// Бүртгэлтэй хэрэглэгчдийн жагсаалт — зөвхөн харах (засах/устгах товч байхгүй).
export default {
    name: 'users',
    data() {
        return {
            loading: false,
            role: '',
            q: '',
            rows: [],
            roles,
            columns: [
                {title: '№', key: 'id', width: 70},
                {
                    title: 'Хэрэглэгч', key: 'first_name', minWidth: 180,
                    render: (h, p) => {
                        const r = p.row;
                        const name = [r.first_name, r.last_name].filter(Boolean).join(' ') || r.login;
                        return h('div', [
                            h('div', {style: {fontWeight: 600}}, name),
                            h('div', {style: {color: '#808695', fontSize: '12px'}}, r.login),
                        ]);
                    },
                },
                {
                    title: 'Холбоо барих', key: 'email', minWidth: 200,
                    render: (h, p) => {
                        const r = p.row;
                        const line = (v, label) => v
                            ? h('div', [
                                h('span', {style: {color: '#808695', fontSize: '12px'}}, label + ': '),
                                h('a', {attrs: {href: (label === 'Утас' ? 'tel:' : 'mailto:') + v}, style: {fontWeight: 600}}, v),
                            ])
                            : null;
                        return h('div', [line(r.phone, 'Утас'), line(r.email, 'И-мэйл')].filter(Boolean));
                    },
                },
                {title: 'Үүрэг', key: 'role', width: 140, render: (h, p) => statusTag(h, roles, String(p.row.role))},
                {
                    title: 'Байгууллага', key: 'shop_name', minWidth: 150,
                    render: (h, p) => h('span', p.row.shop_name || '—'),
                },
                {title: 'Захиалга', key: 'orders_count', width: 100, align: 'center'},
                {title: 'Хүсэлт', key: 'requests_count', width: 100, align: 'center'},
                {
                    title: 'Баталгаажуулах код', key: 'verified_code', width: 160, align: 'center',
                    render: (h, p) => p.row.verified_code
                        ? h('span', {style: {fontWeight: 600, letterSpacing: '2px'}}, String(p.row.verified_code))
                        : h('span', {style: {color: '#808695'}}, '—'),
                },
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
            const params = {};
            if (this.role !== '') params.role = this.role;
            if (this.q) params.q = this.q;
            axios.get('/admin/api/users', {params}).then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
