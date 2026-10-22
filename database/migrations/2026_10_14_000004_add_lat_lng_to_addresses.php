<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/// Хүргэлтийн хаягийн газрын зургийн байршил (апп: газрын зургаас сонгоно).
class AddLatLngToAddresses extends Migration
{
    public function up()
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->after('detail');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
        });
    }

    public function down()
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn(['lat', 'lng']);
        });
    }
}
