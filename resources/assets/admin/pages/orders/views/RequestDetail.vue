<template>
    <Modal :value="value" @input="$emit('input', $event)" :width="640" title="Хүсэлтийн дэлгэрэнгүй" footer-hide class-name="ch-center-modal">
        <div class="ch-modal-body">
            <Spin fix v-if="loading"></Spin>
            <div v-if="d" class="ch-detail">
                <section class="ch-box ch-box-head">
                    <h4>{{ d.title }}</h4>
                    <Tag :color="status.color">{{ status.text }}</Tag>
                </section>

                <section class="ch-box">
                    <h5>Хүсэлт</h5>
                    <dl>
                        <dt>Хэрэглэгч</dt><dd>{{ d.customer_name || d.customer_login }} ({{ d.customer_login }})</dd>
                        <dt>Сэлбэг</dt><dd>{{ d.part_name || '—' }}</dd>
                        <dt>Байрлал</dt><dd>{{ d.position || '—' }}</dd>
                        <dt>Нөхцөл</dt><dd>{{ conditionText[d.condition] || '—' }}</dd>
                        <dt>Хаяг</dt><dd>{{ d.location || '—' }}</dd>
                        <dt>Машин</dt><dd>{{ carText(d.car) }}</dd>
                        <template v-if="d.car && d.car.plate_number"><dt>Улсын дугаар</dt><dd>{{ d.car.plate_number }}</dd></template>
                        <template v-if="d.car && d.car.vin"><dt>VIN</dt><dd>{{ d.car.vin }}</dd></template>
                        <dt>Тайлбар</dt><dd>{{ d.note || '—' }}</dd>
                        <dt>Огноо</dt><dd>{{ d.created_at }}</dd>
                    </dl>
                    <div class="ch-photos" v-if="d.photos && d.photos.length">
                        <a v-for="src in d.photos" :key="src" :href="src" target="_blank"><img :src="src" alt=""></a>
                    </div>
                </section>

                <section class="ch-box">
                    <h5>Ирсэн саналууд ({{ d.offers.length }})</h5>
                    <p v-if="!d.offers.length" class="ch-empty">Санал ирээгүй байна</p>
                    <div v-for="o in d.offers" :key="o.id" class="ch-offer">
                        <div class="ch-offer-head">
                            <b>{{ o.shop_name }}</b>
                            <span class="ch-offer-price">{{ money(o.price) }}</span>
                        </div>
                        <div class="ch-offer-meta">
                            <Tag :color="(offerStatus[o.status] || {}).color">{{ (offerStatus[o.status] || {}).text || o.status }}</Tag>
                            {{ conditionText[o.condition] || o.condition }}<span v-if="o.warranty"> · Баталгаа: {{ o.warranty }}</span>
                            <span v-if="o.shop_phone"> · {{ o.shop_phone }}</span>
                        </div>
                        <div v-if="o.note" class="ch-offer-note">{{ o.note }}</div>
                        <div class="ch-photos" v-if="o.images.length">
                            <a v-for="src in o.images" :key="src" :href="src" target="_blank"><img :src="src" alt=""></a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </Modal>
</template>

<script>
import {money} from '../../common/format';
import {carText, conditionText, offerStatus, requestStatus} from '../../common/detail';

export default {
    name: 'RequestDetail',
    props: {value: Boolean, requestId: [Number, String]},
    data() {
        return {loading: false, d: null, conditionText, offerStatus};
    },
    computed: {
        status() {
            return requestStatus[this.d.status] || {text: this.d.status, color: 'default'};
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
        load() {
            this.d = null;
            this.loading = true;
            axios.get('/admin/api/requests/' + this.requestId).then(({data}) => {
                if (data.status) this.d = data.data;
                else this.$Message.error(data.msg || 'Алдаа гарлаа');
            }).finally(() => (this.loading = false));
        },
    },
};
</script>
