<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/// Дэлгүүрийн дансны мэдээлэл (захиалгын төлбөр шилжүүлэхэд админ харна).
class AddBankAccountToShops extends Migration
{
    public function up()
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('bank_name', 60)->nullable()->after('contact_phone');
            $table->string('bank_account', 40)->nullable()->after('bank_name');
            $table->string('bank_account_name', 100)->nullable()->after('bank_account');
        });
    }

    public function down()
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account', 'bank_account_name']);
        });
    }
}
