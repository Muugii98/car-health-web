<template>
    <div class="echart"></div>
</template>

<script>
import { init } from "echarts/core";

// vue-echarts-ийн оронд. Admin апп lambda-ийн глобал Vue (window.Vue) дээр рендерлэгддэг бол
// vue-echarts нь vue-demi-гээр bundle доторх өөр Vue хуулбарыг авч getCurrentInstance() null болж унадаг.
// echarts-ийг шууд ашигласнаар аль Vue хуулбар ажиллаж байгаагаас хамаарахгүй.
// Ашиглах echarts модулиудыг (chart, component, renderer) хуудас өөрөө `use([...])`-ээр бүртгэнэ.
export default {
    name: "EChart",

    props: {
        option: { type: Object, required: true },
        autoresize: { type: Boolean, default: false },
    },

    watch: {
        option: {
            deep: true,
            handler(val) {
                if (this.chart) this.chart.setOption(val, true);
            },
        },
    },

    mounted() {
        this.chart = init(this.$el);
        this.chart.setOption(this.option);

        if (this.autoresize) {
            this.onResize = () => this.chart && this.chart.resize();
            window.addEventListener("resize", this.onResize);
            if (window.ResizeObserver) {
                this.resizeObserver = new ResizeObserver(this.onResize);
                this.resizeObserver.observe(this.$el);
            }
        }
    },

    beforeDestroy() {
        if (this.onResize) window.removeEventListener("resize", this.onResize);
        if (this.resizeObserver) this.resizeObserver.disconnect();
        if (this.chart) {
            this.chart.dispose();
            this.chart = null;
        }
    },
};
</script>

<style>
.echart {
    width: 100%;
    height: 100%;
}
</style>
