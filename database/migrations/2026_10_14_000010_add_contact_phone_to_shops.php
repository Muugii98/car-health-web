<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/// Дэлгүүрийн холбоо барих утас (нэвтрэх утаснаас тусдаа; хэрэглэгчид саналтай хамт харагдана).
class AddContactPhoneToShops extends Migration
{
    public function up()
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('contact_phone', 20)->nullable()->after('contact_name');
        });
    }

    public function down()
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('contact_phone');
        });
    }
}
