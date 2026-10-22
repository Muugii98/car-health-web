<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/// Үнийн саналд дэлгүүрийн хавсаргасан барааны зургууд (JSON массив, "/uploads/x.jpg").
class AddImagesToOffers extends Migration
{
    public function up()
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->text('images')->nullable()->after('note');
        });
    }

    public function down()
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropColumn('images');
        });
    }
}
