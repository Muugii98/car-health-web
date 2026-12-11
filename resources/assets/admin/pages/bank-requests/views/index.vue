<template>
    <div class="ch-page">
        <h3 class="ch-title">Дансны хүсэлт</h3>
        <Card :bordered="false" class="ch-card">
            <div class="ch-toolbar">
                <RadioGroup v-model="status" type="button" @on-change="load">
                    <Radio v-for="(s, key) in statuses" :key="key" :label="key">{{ s.text }}</Radio>
                </RadioGroup>
                <Button icon="md-refresh" @click="load">Шинэчлэх</Button>
            </div>
            <Table :columns="columns" :data="rows" :loading="loading" no-data-text="Хүсэлт алга"></Table>
        </Card>

        <Modal v-model="rejectOpen" title="Хүсэлт татгалзах" :mask-closable="false">
            <p style="margin-bottom: 8px">Шалтгааныг дэлгүүрт мэдэгдэлээр илгээнэ.</p>
            <Input v-model="rejectNote" type="textarea" :rows="3" maxlength="255" placeholder="Татгалзсан шалтгаан"/>
            <div slot="footer">
                <Button @click="rejectOpen = false">Болих</Button>
                <Button type="error" :loading="busy" :disabled="!rejectNote.trim()" @click="reject">Татгалзах</Button>
            </div>
        </Modal>
    </div>
</template>

<script>
import {bankRequestStatus, bankText, shopRole, statusTag} from '../../common/format';

// Дэлгүүрийн данс солих хүсэлтүүд: хуучин (одоогийн) ба шинэ дансыг харьцуулж батлах / татгалзах.
// Батлавал дэлгүүрийн данс шууд солигдож, хэрэглэгчид шинэ данс харагдана.
export default {
    name: 'bank-requests',
    data() {
        return {
            loading: false,
            busy: false,
            status: 'pending',
            rows: [],
            statuses: bankRequestStatus,
            rejectOpen: false,
            rejectId: null,
            rejectNote: '',
            columns: [
                {title: '№', key: 'id', width: 70},
                {
                    title: 'Дэлгүүр', key: 'shop_name', minWidth: 180,
                    render: (h, p) => h('div', [
                        h('div', {style: {fontWeight: 600}}, p.row.shop_name),
                        h('div', {style: {color: '#808695', fontSize: '12px'}},
                            [shopRole[p.row.shop_role], p.row.shop_district, p.row.shop_address].filter(Boolean).join(' · ')),
                    ]),
                },
                {
                    // Батлахаас өмнө дэлгүүр рүү залгаж дансыг баталгаажуулна
                    title: 'Холбоо барих', key: 'contact_phone', minWidth: 190,
                    render: (h, p) => {
                        const r = p.row;
                        const phone = (num, label) => h('div', [
                            h('span', {style: {color: '#808695', fontSize: '12px'}}, label + ': '),
                            h('a', {attrs: {href: 'tel:' + num}, style: {fontWeight: 600}}, num),
                        ]);
                        return h('div', [
                            r.contact_name ? h('div', {style: {fontWeight: 600}}, r.contact_name) : null,
                            r.contact_phone ? phone(r.contact_phone, 'Утас') : null,
                            r.owner_login && r.owner_login !== r.contact_phone ? phone(r.owner_login, 'Нэвтрэх') : null,
                        ]);
                    },
                },
                {
                    title: 'Одоогийн данс', key: 'current_bank_account', minWidth: 200,
                    render: (h, p) => {
                        const r = p.row;
                        // Шийдэгдсэн хүсэлт дээр хүсэлт үүсэх үеийн дансыг харуулна
                        return r.status === 'pending'
                            ? h('span', bankText(r.current_bank_name, r.current_bank_account, r.current_bank_account_name))
                            : h('span', bankText(r.old_bank_name, r.old_bank_account, r.old_bank_account_name));
                    },
                },
                {
                    title: 'Шинэ данс', key: 'bank_account', minWidth: 200,
                    render: (h, p) => h('span', {style: {fontWeight: 600, color: '#2d8cf0'}},
                        bankText(p.row.bank_name, p.row.bank_account, p.row.bank_account_name)),
                },
                {title: 'Тайлбар', key: 'note', minWidth: 140},
                {title: 'Илгээсэн', key: 'created_at', width: 160},
                {title: 'Төлөв', key: 'status', width: 120, render: (h, p) => statusTag(h, bankRequestStatus, p.row.status)},
                {
                    title: 'Шийдвэр', key: 'action', width: 200, align: 'center',
                    render: (h, p) => {
                        const r = p.row;
                        if (r.status !== 'pending') {
                            return h('div', {style: {fontSize: '12px'}}, [
                                h('div', [r.reviewer_name, r.reviewed_at].filter(Boolean).join(' · ')),
                                r.admin_note ? h('div', {style: {color: '#808695'}}, r.admin_note) : null,
                            ]);
                        }
                        return h('div', [
                            h('Button', {
                                props: {size: 'small', type: 'success', icon: 'md-checkmark'},
                                style: {marginRight: '6px'},
                                on: {click: () => this.approve(r)},
                            }, 'Батлах'),
                            h('Button', {
                                props: {size: 'small', type: 'error', ghost: true, icon: 'md-close'},
                                on: {click: () => this.openReject(r)},
                            }, 'Татгалзах'),
                        ]);
                    },
                },
            ],
        };
    },
    created() {
        this.load();
    },
    methods: {
        load() {
            this.loading = true;
            axios.get('/admin/api/bank-requests', {params: {status: this.status}}).then(({data}) => {
                this.rows = data.data || [];
            }).finally(() => (this.loading = false));
        },
        approve(r) {
            this.$Modal.confirm({
                title: 'Данс солихыг батлах уу?',
                content: `<p><b>${this.escape(r.shop_name)}</b></p>`
                    + `<p>Холбоо барих: ${this.escape([r.contact_name, r.contact_phone || r.owner_login].filter(Boolean).join(' · '))}</p>`
                    + `<p>Одоогийн: ${this.escape(bankText(r.current_bank_name, r.current_bank_account, r.current_bank_account_name))}</p>`
                    + `<p>Шинэ: <b>${this.escape(bankText(r.bank_name, r.bank_account, r.bank_account_name))}</b></p>`
                    + '<p style="margin-top:8px;color:#ed4014">Батлахаас өмнө дансыг дэлгүүртэй утсаар баталгаажуулна уу.</p>',
                okText: 'Батлах',
                cancelText: 'Болих',
                loading: true,
                onOk: () => this.post(`/admin/api/bank-requests/${r.id}/approve`, {}).finally(() => this.$Modal.remove()),
            });
        },
        openReject(r) {
            this.rejectId = r.id;
            this.rejectNote = '';
            this.rejectOpen = true;
        },
        reject() {
            this.busy = true;
            this.post(`/admin/api/bank-requests/${this.rejectId}/reject`, {admin_note: this.rejectNote.trim()})
                .then((ok) => ok && (this.rejectOpen = false))
                .finally(() => (this.busy = false));
        },
        post(url, body) {
            return axios.post(url, body).then(({data}) => {
                if (!data.status) {
                    this.$Message.error(data.msg || 'Алдаа гарлаа');
                    this.load();
                    return false;
                }
                this.$Message.success(data.msg);
                this.load();
                return true;
            }).catch(() => {
                this.$Message.error('Сервертэй холбогдож чадсангүй');
                return false;
            });
        },
        // Modal.confirm-ийн content нь HTML тул дэлгүүрийн оруулсан текстийг escape хийнэ
        escape(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
        },
    },
};
</script>
