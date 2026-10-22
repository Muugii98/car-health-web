const mix = require("laravel-mix");
// Apple Silicon дээр node-notifier-ийн x86 binary (terminal-notifier) ажиллахгүй (spawn -86)
mix.disableNotifications();
const path = require("path");
const fs = require("fs");
require("laravel-mix-merge-manifest");
// const SWPrecacheWebpackPlugin = require("sw-precache-webpack-plugin");
const lambdaRoot = process.env.LAMBDA_ROOT;
const lambdaModule = process.env.LAMBDA_ROOT+"/src/modules";
const dataform_custom = "./resources/assets/dataform_custom/";
const datagrid_custom = "./resources/assets/datagrid_elements/";

if (!fs.existsSync(dataform_custom)) {
    fs.mkdirSync(dataform_custom);
}

if (!fs.existsSync(datagrid_custom)) {
    fs.mkdirSync(datagrid_custom);
}

mix.webpackConfig({
    plugins: [
        // new SWPrecacheWebpackPlugin({
        //     cacheId: "lambda-pwa-app",
        //     filename: "service-worker-cache.js",
        //     staticFileGlobs: ["/public/**/*.{js,css}", "/"],
        //     minify: true,
        //     stripPrefix: "/public/",
        //     dontCacheBustUrlsMatching: /\.\w{6}\./
        // })
    ],
    output: {
        chunkFilename: mix.inProduction()
            ? "assets/lambda/js/chunks/[name].[chunkhash].js"
            : "assets/lambda/js/chunks/[name].js",
    },
    resolve: {
        modules: [
            path.resolve(__dirname, "./node_modules"),
            path.resolve(`${lambdaRoot}`, "node_modules"),
        ],
        alias: {
            dataform_custom: path.resolve(__dirname, dataform_custom),
            datagrid_custom: path.resolve(__dirname, datagrid_custom),
            agent: path.resolve(__dirname, "./resources/assets/agent/"),
            vue$: "vue/dist/vue.common.js",
        },
        extensions: ["*", ".js", ".ts", ".vue", ".json"],
        symlinks: false,
    },
});

mix.options({
    processCssUrls: false,
}).setPublicPath("public");

mix.styles(
    [
        `${lambdaRoot}/node_modules/` + "iview/dist/styles/iview.css",
        `${lambdaRoot}/node_modules/` + "leaflet/dist/leaflet.css",
        `${lambdaRoot}/node_modules/` + "leaflet-draw/dist/leaflet.draw.css",
        `${lambdaRoot}/node_modules/` +
            "leaflet.fullscreen/Control.FullScreen.css",
        `${lambdaRoot}/node_modules/` +
            "vue-multiselect/dist/vue-multiselect.min.css",
        `${lambdaRoot}/node_modules/` +
            "ag-grid-community/dist/styles/ag-grid.css",
        `${lambdaRoot}/node_modules/` +
            "ag-grid-community/dist/styles/ag-theme-balham.css",
    ],
    "public/assets/lambda/css/vendor.css"
);

// vendor.css нь processCssUrls:false-тойгоор нэгтгэгддэг тул leaflet / leaflet-draw /
// fullscreen CSS доторх relative url('images/...') нь public/assets/lambda/css/images/ руу заана.
// Тэнд зураг байхгүй бол газрын зургийн draw toolbar, layer, marker icon-ууд харагдахгүй
// тул build бүрт node_modules-оос copy хийнэ.
mix.copy(`${lambdaRoot}/node_modules/leaflet/dist/images`, "public/assets/lambda/css/images");
mix.copy(`${lambdaRoot}/node_modules/leaflet-draw/dist/images`, "public/assets/lambda/css/images");
mix.copy(`${lambdaRoot}/node_modules/leaflet.fullscreen/icon-fullscreen.svg`, "public/assets/lambda/css/icon-fullscreen.svg");

mix.extract(
    ["ag-grid-community", "ag-grid-enterprise", "ag-grid-vue"],
    "public/assets/lambda/js/datagrid-vendor.js"
);

mix.extract(
    [
        "sql-formatter",
        "sql-parser",
        "jQuery-QueryBuilder",
        "axios",
        "iview",
        "leaflet",
        "esri-leaflet",
        "leaflet.fullscreen",
        "leaflet-draw",
        "leaflet-rotatedmarker",
        "leaflet.gridlayer.googlemutant",
        "lodash",
        "normalize.css",
        "vue",
        "vuex",
        "vue-router",
    ],
    "public/assets/lambda/js/vendor.js"
)
    .version()
    .mergeManifest();

const compileModules = () => {
    // if (mix.inProduction()) {
    mix.js(
        "resources/assets/admin/index.js",
        "public/assets/admin/js/bundle.js"
    ).vue();
    mix.sass(
        "resources/assets/admin/scss/style.scss",
        "public/assets/admin/css/bundle.css"
    );
    // }

    mix.js(`${lambdaRoot}/src/index.js`, `public/assets/lambda/js/puzzle.js`)
        .vue()
        .sass(
            `${lambdaRoot}/src/scss/style.scss`,
            `public/assets/lambda/css/puzzle.css`
        )

        .js(
            `${lambdaModule}/agent/index.js`,
            `public/assets/lambda/js/agent.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/agent/scss/agent.scss`,
            `public/assets/lambda/css/agent.css`
        )

        .js(`${lambdaModule}/agent/auth.js`, `public/assets/lambda/js/auth.js`)
        .vue()
        .sass(
            `${lambdaModule}/agent/scss/auth.scss`,
            `public/assets/lambda/css/auth.css`
        )

        .js(`${lambdaModule}/krud/index.js`, "public/assets/lambda/js/krud.js")
        .vue()
        .sass(
            `${lambdaModule}/krud/scss/krud.scss`,
            `public/assets/lambda/css/krud.css`
        )

        .js(
            `${lambdaModule}/datagrid/index.js`,
            `public/assets/lambda/js/datagrid.js`
        )
        .vue()
        .js(
            `${lambdaModule}/datagrid/index-builder.js`,
            `public/assets/lambda/js/datagrid-builder.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/datagrid/scss/style.scss`,
            `public/assets/lambda/css/datagrid.css`
        )

        .js(
            `${lambdaModule}/report/index.js`,
            `public/assets/lambda/js/report.js`
        )
        .vue()
        .js(
            `${lambdaModule}/report/index-builder.js`,
            `public/assets/lambda/js/report-builder.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/report/scss/style.scss`,
            `public/assets/lambda/css/report.css`
        )

        .js(
            `${lambdaModule}/dataform/index.js`,
            `public/assets/lambda/js/dataform.js`
        )
        .vue()
        .js(
            `${lambdaModule}/dataform/index-builder.js`,
            `public/assets/lambda/js/dataform-builder.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/dataform/scss/style.scss`,
            `public/assets/lambda/css/dataform.css`
        )

        .js(
            `${lambdaModule}/datasource/index.js`,
            `public/assets/lambda/js/datasource.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/datasource/scss/style.scss`,
            `public/assets/lambda/css/datasource.css`
        )

        .js(`${lambdaModule}/page/index.js`, "public/assets/lambda/js/page.js")
        .vue()
        .js(
            `${lambdaModule}/page/page-nav.js`,
            "public/assets/lambda/js/page-nav.js"
        )
        .vue()

        .js(
            `${lambdaModule}/moqup/index.js`,
            `public/assets/lambda/js/moqup.js`
        )
        .vue()
        .sass(
            `${lambdaModule}/moqup/scss/style.scss`,
            `public/assets/lambda/css/moqup.css`
        )

        .js(
            `${lambdaModule}/chart/index.js`,
            "public/assets/lambda/js/chart.js"
        )
        .vue()
        .sass(
            `${lambdaModule}/chart/scss/style.scss`,
            "public/assets/lambda/css/chart.css"
        )

        .js(
            `${lambdaModule}/notify/index.js`,
            `public/assets/lambda/js/notification.js`
        )
        .vue()

        .js(
            `${lambdaModule}/logger/index.js`,
            "public/assets/lambda/js/logger.js"
        )
        .sass(
            `${lambdaModule}/logger/scss/logger.scss`,
            "public/assets/lambda/css/logger.css"
        )
        .sourceMaps();
};

const compileTemplate = () => {
    mix.js(
        `${lambdaRoot}/src/template/paper/index.js`,
        `public/assets/lambda/js/paper.js`
    )
        .vue()
        .sass(
            `${lambdaRoot}/src/template/paper/scss/style.scss`,
            `public/assets/lambda/css/paper.css`
        );
};

console.log("COMPILING LAMBDA");
compileModules();
compileTemplate();
