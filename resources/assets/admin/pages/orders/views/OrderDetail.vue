<template>
    <Modal :value="value" @input="$emit('input', $event)" :width="640" title="Захиалгын дэлгэрэнгүй" footer-hide class-name="ch-center-modal">
        <div class="ch-modal-body">
            <Spin fix v-if="loading"></Spin>
            <div v-if="d" class="ch-detail">
                <section class="ch-box ch-box-head">
                    <div class="ch-head-main">
                        <h4>{{ d.no }}</h4>
                        <div class="ch-head-meta">Захиалсан: {{ d.created_at || '—' }}<span v-if="d.reference_code"> · Гүйлгээний утга: <b>{{ d.reference_code }}</b></span></div>
                    </div>
                    <Tag :color="status.color">{{ status.text }}</Tag>
                    <Tag :color="d.payment_status === 'paid' ? 'green' : 'default'">{{ d.payment_status === 'paid' ? 'Төлсөн' : 'Төлөөгүй' }}</Tag>
                </section>

                <section class="ch-box">
                    <h5>Захиалгын явц</h5>
                    <ol class="ch-steps">
                        <li v-for="st in steps" :key="st.key" :class="{done: st.done, current: st.key === currentStep}">
                            <span class="ch-step-dot"><Icon v-if="st.done" type="md-checkmark" size="14"/></span>
                            <span class="ch-step-body"><b>{{ st.label }}</b><small v-if="st.at">{{ st.at }}</small></span>
                        </li>
                    </ol>
                    <p class="ch-now">Одоо: <b>{{ status.text }}</b><span v-if="hint"> — {{ hint }}</span></p>
                </section>

                <section class="ch-box ch-payout">
                    <h5>Дэлгүүрт шилжүүлэх</h5>
                    <Alert v-if="warning" type="warning" show-icon class="ch-payout-alert">{{ warning }}</Alert>
                    <div class="ch-payout-amount">
                        <div>
                            <div class="ch-payout-label">Шилжүүлэх дүн</div>
                            <div class="ch-payout-value">{{ money(d.amount) }}</div>
                        </div>
                        <Button size="small" icon="md-copy" @click="copy(d.amount, 'Дүн')">Хуулах</Button>
                    </div>
                    <dl class="ch-payout-info">
                        <dt>Хүлээн авагч</dt><dd><b>{{ d.shop_name }}</b></dd>
                        <template v-if="d.bank_account">
                            <dt>Банк</dt><dd>{{ d.bank_name || '—' }}</dd>
                            <dt>Дансны дугаар</dt>
                            <dd class="ch-copy-row"><b>{{ d.bank_account }}</b>
                                <Button size="small" type="text" icon="md-copy" @click="copy(d.bank_account, 'Дансны дугаар')"></Button></dd>
                            <dt>Данс эзэмшигч</dt><dd>{{ d.bank_account_name || '—' }}</dd>
                        </template>
                        <dt>Гүйлгээний утга</dt>
                        <dd class="ch-copy-row">{{ d.reference_code || ('Захиалга ' + d.no) }}
                            <Button v-if="d.reference_code" size="small" type="text" icon="md-copy" @click="copy(d.reference_code, 'Гүйлгээний утга')"></Button></dd>
                        <template v-if="d.paid_at"><dt>Төлсөн цаг</dt><dd>{{ d.paid_at }}</dd></template>
                        <template v-if="d.confirmed_at"><dt>Баталгаажсан цаг</dt><dd>{{ d.confirmed_at }}</dd></template>
                        <template v-if="d.completed_at"><dt>Дууссан цаг</dt><dd>{{ d.completed_at }}</dd></template>
                        <dt>Холбогдох</dt><dd>{{ [d.shop_contact, d.shop_phone].filter(Boolean).join(' · ') || '—' }}</dd>
                    </dl>
                    <p v-if="!d.bank_account" class="ch-empty">Дэлгүүрийн дансны мэдээлэл оруулаагүй байна. Дээрх утсаар холбогдож дансыг лавлана уу.</p>
                </section>

                <section class="ch-box" v-if="d.receipt_url || needsReceiptHint">
                    <h5>Гүйлгээний зураг</h5>
                    <a v-if="d.receipt_url" class="ch-receipt" :href="d.receipt_url" target="_blank" rel="noopener">
                        <img :src="d.receipt_url" alt="Гүйлгээний зураг">
                        <span class="ch-receipt-zoom"><Icon type="md-eye" size="16"/> Дарж томруулах</span>
                    </a>
                    <p v-else class="ch-empty">Хэрэглэгч одоогоор гүйлгээний зураг хавсаргаагүй байна.</p>
                    <p v-if="d.receipt_url && d.paid_at" class="ch-receipt-meta">Төлсөн гэж мэдэгдсэн: {{ d.paid_at }}<span v-if="d.reference_code"> · Гүйлгээний утга: <b>{{ d.reference_code }}</b></span></p>
                </section>

                <section class="ch-box">
                    <h5>Захиалга</h5>
                    <dl>
                        <dt>Дүн</dt><dd><b>{{ money(d.amount) }}</b></dd>
                        <dt>Огноо</dt><dd>{{ d.created_at }}</dd>
                        <dt>Хүргэлт</dt><dd>{{ d.address_detail ? d.address_title + ' — ' + d.address_detail : 'Очиж авах' }}</dd>
                    </dl>
                </section>

                <section class="ch-box">
                    <h5>Хэрэглэгч</h5>
                    <dl>
                        <dt>Нэр</dt><dd>{{ d.customer_name || '—' }}</dd>
                        <dt>Утас</dt><dd>{{ d.customer_login }}</dd>
                        <dt>И-мэйл</dt><dd>{{ d.customer_email || '—' }}</dd>
                    </dl>
                </section>

                <section class="ch-box">
                    <h5>Дэлгүүр</h5>
                    <dl>
                        <dt>Нэр</dt><dd>{{ d.shop_name }}</dd>
                        <dt>Хаяг</dt><dd>{{ d.shop_address || '—' }}</dd>
                        <dt>Холбогдох</dt><dd>{{ [d.shop_contact, d.shop_phone].filter(Boolean).join(' · ') || '—' }}</dd>
                    </dl>
                </section>

                <section class="ch-box">
                    <h5>Хүсэлт</h5>
                    <dl>
                        <dt>Сэлбэг</dt><dd>{{ d.part_title || '—' }}</dd>
                        <dt>Байрлал</dt><dd>{{ d.position || '—' }}</dd>
                        <dt>Нөхцөл</dt><dd>{{ conditionText[d.request_condition] || '—' }}</dd>
                        <dt>Машин</dt><dd>{{ carText(d.car) }}</dd>
                        <template v-if="d.car && d.car.plate_number"><dt>Улсын дугаар</dt><dd>{{ d.car.plate_number }}</dd></template>
                        <template v-if="d.car && d.car.vin"><dt>VIN</dt><dd>{{ d.car.vin }}</dd></template>
                        <dt>Тайлбар</dt><dd>{{ d.request_note || '—' }}</dd>
                    </dl>
                    <div class="ch-photos" v-if="d.photos && d.photos.length">
                        <a v-for="src in d.photos" :key="src" :href="src" target="_blank"><img :src="src" alt=""></a>
                    </div>
                </section>

                <section class="ch-box">
                    <h5>Сонгосон санал</h5>
                    <dl>
                        <dt>Үнэ</dt><dd>{{ money(d.offer_price) }}</dd>
                        <dt>Нөхцөл</dt><dd>{{ conditionText[d.offer_condition] || '—' }}</dd>
                        <dt>Баталгаа</dt><dd>{{ d.warranty || '—' }}</dd>
                        <dt>Тайлбар</dt><dd>{{ d.offer_note || '—' }}</dd>
                    </dl>
                    <div class="ch-photos" v-if="d.images && d.images.length">
                        <a v-for="src in d.images" :key="src" :href="src" target="_blank"><img :src="src" alt=""></a>
                    </div>
                </section>
            </div>
        </div>
    </Modal>
</template>

<script>
import {money, orderStatus} from '../../common/format';
import {carText, conditionText} from '../../common/detail';

export default {
    name: 'OrderDetail',
    props: {value: Boolean, orderId: [Number, String]},
    data() {
        return {loading: false, d: null, conditionText};
    },
    computed: {
        status() {
            return orderStatus[this.d.status] || {text: this.d.status, color: 'default'};
        },
        // Явцын алхмууд: захиалга → төлбөр шилжүүлэх → дэлгүүр шалгах → бараа хүлээн авах
        steps() {
            const at = {created: this.d.created_at, paid: this.d.paid_at, confirmed: this.d.confirmed_at, done: this.d.completed_at};
            const st = this.d.status;
            const idx = st === 'paid_by_user' || st === 'disputed' ? 2
                : st === 'confirmed_paid' || st === 'shipped' ? 2
                : st === 'completed' || st === 'delivered' ? 3 : 1;
            const keys = ['created', 'paid', 'confirmed', 'done'];
            const labels = ['Захиалга баталгаажсан', 'Төлбөр шилжүүлэх', 'Дэлгүүр төлбөр шалгах', 'Бараа хүлээн авах'];
            return labels.map((label, i) => ({key: keys[i], label, at: at[keys[i]], done: i < idx || st === 'completed' || st === 'delivered'}));
        },
        currentStep() {
            const st = this.d.status;
            if (st === 'completed' || st === 'delivered') return 'done';
            if (st === 'paid_by_user' || st === 'disputed' || st === 'confirmed_paid' || st === 'shipped') return 'confirmed';
            return 'paid';
        },
        hint() {
            const m = {
                pending: 'Хэрэглэгч дэлгүүрийн данс руу шилжүүлж, гүйлгээний зургаа хавсаргана.',
                paid_by_user: 'Хэрэглэгч төлбөрөө шилжүүлсэн гэж мэдэгдлээ. Дэлгүүр дансаа шалгаж баталгаажуулна.',
                confirmed_paid: 'Төлбөр баталгаажлаа. Хүргэлттэй бол дэлгүүр хүргэлтэнд гаргана, үгүй бол хүлээлгэн өгнө.',
                shipped: 'Бараа хүргэлтэнд гарсан. Хэрэглэгч хүлээн авснаа баталгаажуулна.',
                disputed: 'Дэлгүүр 48 цагийн дотор баталгаажуулаагүй байна. Дансаа шалгах шаардлагатай.',
                completed: 'Захиалга дууслаа.',
                delivered: 'Захиалга дууслаа.',
                cancelled: 'Захиалга цуцлагдсан.',
            };
            return m[this.d.status] || '';
        },
        needsReceiptHint() {
            return ['paid_by_user', 'confirmed_paid', 'shipped', 'completed', 'delivered', 'disputed'].includes(this.d.status);
        },
        // Шилжүүлэх хэрэггүй/эрсдэлтэй төлвүүдэд сануулга
        warning() {
            if (this.d.status === 'cancelled') return 'Захиалга цуцлагдсан тул шилжүүлэг хийхгүй.';
            if (this.d.payment_status !== 'paid') return 'Хэрэглэгч төлбөрөө төлөөгүй (эсвэл буцаагдсан) байна.';
            return '';
        },
    },
    watch: {
        value(open) {
            if (open) this.load();
        },
    },
    methods: {
        money,
        carText,
        copy(value, label) {
            const text = String(value);
            const done = () => this.$Message.success(label + ' хууллаа: ' + text);
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
                return;
            }
            // http (valet .test) дээр clipboard API ажиллахгүй тул түр textarea ашиглана
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            done();
        },
        load() {
            this.d = null;
            this.loading = true;
            axios.get('/admin/api/orders/' + this.orderId).then(({data}) => {
                if (data.status) this.d = data.data;
                else this.$Message.error(data.msg || 'Алдаа гарлаа');
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
