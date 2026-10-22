<template>
    <Modal :value="value" @input="$emit('input', $event)" :width="640" title="Захиалгын дэлгэрэнгүй" footer-hide class-name="ch-center-modal">
        <div class="ch-modal-body">
            <Spin fix v-if="loading"></Spin>
            <div v-if="d" class="ch-detail">
                <section class="ch-box ch-box-head">
                    <h4>{{ d.no }}</h4>
                    <Tag :color="status.color">{{ status.text }}</Tag>
                    <Tag :color="d.payment_status === 'paid' ? 'green' : 'default'">{{ d.payment_status === 'paid' ? 'Төлсөн' : 'Төлөөгүй' }}</Tag>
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
                        <dd class="ch-copy-row">Захиалга {{ d.no }}
                            <Button size="small" type="text" icon="md-copy" @click="copy('Захиалга ' + d.no, 'Гүйлгээний утга')"></Button></dd>
                        <dt>Холбогдох</dt><dd>{{ [d.shop_contact, d.shop_phone].filter(Boolean).join(' · ') || '—' }}</dd>
                    </dl>
                    <p v-if="!d.bank_account" class="ch-empty">Дэлгүүрийн дансны мэдээлэл оруулаагүй байна. Дээрх утсаар холбогдож дансыг лавлана уу.</p>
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
