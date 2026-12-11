@extends('template::paper', ['title' => config('lambda.title')])

@section('meta')
    <link rel="icon" type="image/png" href="/favicon.png?v=3">
    <link rel="shortcut icon" href="/favicon.ico?v=3">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
@endsection

@push('styles')
    <link href="https://fonts.googleapis.com/css?family=Roboto+Condensed|Roboto:300,400,500,700" rel="stylesheet">
    <link rel="stylesheet" href="/assets/lambda/fonts/flaticons/flatIcons.css?v=20261211">
    <link rel="stylesheet" href="/assets/lambda/fonts/themify/themify-icons.css?v=20261211">
    <link rel="stylesheet" href="/assets/lambda/fonts/iconsax/style.css?v=20261211">
        <link rel="stylesheet" href="/vendor/leaflet-draw/leaflet.draw.css"/>
    <link rel="stylesheet" href="/assets/lambda/fonts/iconsax/style.css?v=20261211">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/0.4.2/leaflet.draw.css"/>
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/dataform.css') }}">
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/datagrid.css') }}">
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/agent.css') }}">
    <link rel="stylesheet" href="{{ mix('assets/lambda/css/krud.css') }}">
    <link rel="stylesheet" href="{{ mix('assets/admin/css/bundle.css') }}">

@endpush

@section('app')
    <div id="app" class="app-wrapper"></div>
@endsection

@push('scripts')
    <script>
        window.logo = '{{config('lambda.logo')}}';
        window.title = '{{config('lambda.title')}}';
        window.init = {
            user: {!! json_encode(Auth::user()) !!},
            // Дэлгүүр / засварын газар нэвтэрсэн эсэх (цэс, самбар шүүхэд)
            isShop: {!! json_encode($isShop ?? false) !!},
            permissions: {!! json_encode($permissions) !!},
            cruds: {!! json_encode($cruds) !!},
            drivers: {!! json_encode($drivers ?? []) !!},
            restaurants: {!! json_encode($restaurants ?? []) !!},
            agents: {!! json_encode($agents ?? []) !!},
            zones: {!! json_encode($zones ?? []) !!},
            menu: {!! $menu ?: 'null' !!},
            dbSchema: {!! json_encode($dbSchema) !!},
            gridList: {!! json_encode($gridList) !!},
            data_form_custom_elements: {!! json_encode(isset(config('lambda')['data_form_custom_elements']) ? config('lambda')['data_form_custom_elements'] : []) !!},
            data_grid_custom_elements: {!! json_encode(isset(config('lambda')['data_grid_custom_elements']) ? config('lambda')['data_grid_custom_elements'] : []) !!},
        }
        window.lambda = {!! json_encode(config('lambda')) !!};
    </script>

{{--    <script type="text/javascript"--}}
{{--            src="https://maps.googleapis.com/maps/api/js?v=3.exp&key=AIzaSyDJZAnIp-j3EH7HxB8wnBhszawu_yqtSsc&language=en"></script>--}}
    <script src="https://www.gstatic.com/firebasejs/7.14.0/firebase-app.js"></script>
    <script src="https://www.gstatic.com/firebasejs/7.14.0/firebase-messaging.js"></script>
    <script type="text/javascript" src="/vendor/echart/echarts-en.js"></script>
    <script type="text/javascript" src="/vendor/ckeditor/ckeditor.js"></script>
    <script src="/vendor/echart/theme/macarons.js"></script>


    <script src="{{ mix('assets/lambda/js/dataform.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/datagrid.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/krud.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/agent.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/notification.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/page.js') }}"></script>
    <script src="{{ mix('assets/lambda/js/page-nav.js') }}"></script>
{{--    <script src="{{ mix('assets/admin/js/manifest.js') }}"></script>--}}
{{--    <script src="{{ mix('assets/admin/js/vendor.js') }}"></script>--}}
    <script src="{{ mix('assets/admin/js/bundle.js') }}"></script>
    <script src="/vendor/leaflet-draw/leaflet.draw.js"></script>
@endpush
