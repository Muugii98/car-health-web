let mix = require("laravel-mix");
// Apple Silicon дээр node-notifier-ийн x86 binary (terminal-notifier) ажиллахгүй (spawn -86)
mix.disableNotifications();
const path = require("path");

require("laravel-mix-merge-manifest");

mix.webpackConfig({
    output: {
        chunkFilename: mix.inProduction()
            ? "js/chunks/[name].[chunkhash].js"
            : "js/chunks/[name].js",
        // lambda build-тэй нэг хуудсан дээр зэрэг ачаалагддаг тул webpack runtime-ийн
        // global (webpackChunk*) нэр давхцахгүй байх ёстой — эс бөгөөс lambda-ийн
        // async chunk-ууд (жишээ нь /p/... хуудсууд) admin runtime-д баригдаж эвдэрнэ
        uniqueName: "carHealthApp"
    },

    resolve: {
        modules: [
            path.resolve(__dirname, './node_modules'),
        ],
        alias: {
            modules: path.resolve(__dirname, "./node_modules"),
            vue$: "vue/dist/vue.common.js"
        },
        extensions: ["*", ".js", ".ts", ".vue", ".json"],
        symlinks: false
    }
});

mix.options({
    processCssUrls: false
}).setPublicPath("public");

console.log("Compiling - client only admin");
mix.js("resources/assets/admin/index.js", "public/assets/admin/js/bundle.js").vue();
mix.sass("resources/assets/admin/scss/style.scss", "public/assets/admin/css/bundle.css");


// extract() хэрэглэхгүй: admin bundle нь lambda build-ийн webpack runtime-тай
// мөргөлдөхгүйн тулд дан өөрийгөө агуулсан файл байх ёстой
// (admin.blade.php дээр manifest.js/vendor.js ачаалдаггүй)
// mix.extract(
//     [
//         "axios",
//         "vue",
//         "vue-router"
//     ],
//     "public/assets/admin/js/vendor.js"
// );

mix.version();
mix.mergeManifest();
