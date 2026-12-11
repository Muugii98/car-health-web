<template>
    <Modal :value="value" :title="shopId ? 'Дэлгүүр засах' : 'Дэлгүүр нэмэх'" width="640" :mask-closable="false"
           @on-visible-change="onVisible">
        <Spin v-if="loading" fix></Spin>
        <Form ref="form" :model="form" :rules="rules" :label-width="150">
            <Divider orientation="left" size="small">Нэвтрэх эрх</Divider>
            <FormItem label="Төрөл" prop="role">
                <RadioGroup v-model="form.role">
                    <Radio v-for="(text, id) in roles" :key="id" :label="Number(id)" :disabled="!!shopId">{{ text }}</Radio>
                </RadioGroup>
            </FormItem>
            <FormItem label="Нэвтрэх утас" prop="phone">
                <Input v-model="form.phone" :disabled="!!shopId" maxlength="8" placeholder="8 оронтой утас"/>
            </FormItem>
            <FormItem :label="shopId ? 'Шинэ нууц үг' : 'Нууц үг'" prop="password">
                <!-- type="password" биш: Chrome үүнийг админы өөрийн нууц үг гэж үзэж "Save password?" асуудаг.
                     Админ дэлгүүрт хэлж өгөх нууц үг тул харагдаж байна. -->
                <Input v-model="form.password" autocomplete="off"
                       :placeholder="shopId ? 'Хоосон бол өөрчлөхгүй' : 'Хамгийн багадаа 6 тэмдэгт'"/>
            </FormItem>

            <Divider orientation="left" size="small">Дэлгүүрийн мэдээлэл</Divider>
            <FormItem label="Нэр" prop="shop_name">
                <Input v-model="form.shop_name" maxlength="150"/>
            </FormItem>
            <FormItem label="Холбогдох хүн" prop="name">
                <Input v-model="form.name" maxlength="100"/>
            </FormItem>
            <FormItem label="Холбогдох утас" prop="shop_phone">
                <Input v-model="form.shop_phone" maxlength="8" placeholder="Хоосон бол нэвтрэх утас"/>
            </FormItem>
            <FormItem label="Дүүрэг" prop="district">
                <Input v-model="form.district" maxlength="100"/>
            </FormItem>
            <FormItem label="Хаяг" prop="shop_address">
                <Input v-model="form.shop_address" maxlength="255"/>
            </FormItem>
            <FormItem label="Тайлбар" prop="description">
                <Input v-model="form.description" type="textarea" :rows="2" maxlength="1000"/>
            </FormItem>
            <FormItem v-if="shopId" label="Төлөв" prop="status">
                <Select v-model="form.status">
                    <Option v-for="(s, key) in statuses" :key="key" :value="key">{{ s.text }}</Option>
                </Select>
            </FormItem>

            <Divider orientation="left" size="small">Төлбөр хүлээн авах данс</Divider>
            <Alert v-if="pendingRequest" type="warning" show-icon>
                Дэлгүүр данс солих хүсэлт илгээсэн байна:
                {{ bankText(pendingRequest.bank_name, pendingRequest.bank_account, pendingRequest.bank_account_name) }}.
                Энд дансыг шууд солибол тэр хүсэлт цуцлагдана.
            </Alert>
            <FormItem label="Банк" prop="bank_name">
                <Input v-model="form.bank_name" maxlength="60" placeholder="Жишээ: Хаан банк"/>
            </FormItem>
            <FormItem label="Дансны дугаар" prop="bank_account">
                <Input v-model="form.bank_account" maxlength="40"/>
            </FormItem>
            <FormItem label="Данс эзэмшигч" prop="bank_account_name">
                <Input v-model="form.bank_account_name" maxlength="100"/>
            </FormItem>
        </Form>
        <div slot="footer">
            <Button @click="$emit('input', false)">Болих</Button>
            <Button type="primary" :loading="saving" @click="save">Хадгалах</Button>
        </div>
    </Modal>
</template>

<script>
import {bankText, shopRole, shopStatus} from '../../common/format';

const empty = () => ({
    role: 3, phone: '', password: '', name: '', shop_name: '', shop_phone: '', district: '',
    shop_address: '', description: '', status: 'active', bank_name: '', bank_account: '', bank_account_name: '',
});

// Дэлгүүр нэмэх / засах цонх. shopId байвал засна (/admin/api/shops/{id}), үгүй бол шинээр бүртгэнэ.
export default {
    name: 'shop-form',
    props: {
        value: Boolean,
        shopId: {type: Number, default: null},
    },
    data() {
        const phone = (required) => [
            ...(required ? [{required: true, message: 'Утас оруулна уу'}] : []),
            {pattern: /^\d{8}$/, message: '8 оронтой утас оруулна уу'},
        ];
        return {
            loading: false,
            saving: false,
            form: empty(),
            pendingRequest: null,
            roles: shopRole,
            statuses: shopStatus,
            bankText,
            rules: {
                phone: phone(true),
                shop_phone: phone(false),
                password: [{
                    validator: (rule, v, cb) => {
                        if (!v && !this.shopId) return cb(new Error('Нууц үг оруулна уу'));
                        if (v && v.length < 6) return cb(new Error('Хамгийн багадаа 6 тэмдэгт'));
                        cb();
                    },
                }],
                shop_name: [{required: true, message: 'Нэр оруулна уу'}],
                name: [{required: true, message: 'Холбогдох хүний нэр оруулна уу'}],
                shop_address: [{required: true, message: 'Хаяг оруулна уу'}],
                bank_name: [{required: true, message: 'Банкны нэр оруулна уу'}],
                bank_account: [
                    {required: true, message: 'Дансны дугаар оруулна уу'},
                    {pattern: /^[A-Za-z0-9 ]{4,40}$/, message: 'Зөвхөн тоо, латин үсэг (4–40)'},
                ],
                bank_account_name: [{required: true, message: 'Данс эзэмшигчийн нэр оруулна уу'}],
            },
        };
    },
    methods: {
        onVisible(open) {
            if (!open) {
                this.$emit('input', false);
                return;
            }
            this.form = empty();
            this.pendingRequest = null;
            this.$refs.form.resetFields();
            if (this.shopId) this.load();
        },
        load() {
            this.loading = true;
            axios.get('/admin/api/shops/' + this.shopId).then(({data}) => {
                if (!data.status) {
                    this.$Message.error(data.msg || 'Алдаа гарлаа');
                    return;
                }
                const s = data.data;
                this.pendingRequest = s.pending_bank_request;
                this.form = {
                    ...empty(),
                    role: s.role, phone: s.owner_login || '', name: s.contact_name || '', shop_name: s.name || '',
                    shop_phone: s.contact_phone || '', district: s.district || '', shop_address: s.address || '',
                    description: s.description || '', status: s.status || 'active',
                    bank_name: s.bank_name || '', bank_account: s.bank_account || '', bank_account_name: s.bank_account_name || '',
                };
            }).finally(() => (this.loading = false));
        },
        save() {
            this.$refs.form.validate((ok) => {
                if (!ok) return;
                this.saving = true;
                const url = '/admin/api/shops' + (this.shopId ? '/' + this.shopId : '');
                axios.post(url, this.form).then(({data}) => {
                    if (!data.status) {
                        const first = data.error && Object.values(data.error)[0];
                        this.$Message.error((first && first[0]) || data.msg || 'Алдаа гарлаа');
                        return;
                    }
                    this.$Message.success(data.msg || 'Хадгаллаа');
                    this.$emit('saved', data.data);
                    this.$emit('input', false);
                }).catch(() => this.$Message.error('Сервертэй холбогдож чадсангүй'))
                    .finally(() => (this.saving = false));
            });
        },
    },
};
</script>
