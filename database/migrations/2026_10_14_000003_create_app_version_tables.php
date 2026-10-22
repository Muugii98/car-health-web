<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/// Мобайл аппын хувилбар шалгах хүснэгтүүд (fat-admin-тай ижил бүтэц).
class CreateAppVersionTables extends Migration
{
    public function up()
    {
        Schema::create('app_version', function (Blueprint $table) {
            $table->id();
            $table->string('version', 40);                        // "1.0.0+1" (pubspec version)
            $table->string('platform_type', 20);                  // android | ios
            $table->boolean('is_accepted')->default(1);           // 0 бол энэ хувилбарыг ашиглахыг хориглоно
            $table->boolean('is_checking')->default(0);           // 1 бол store-ийн шалгалтад буй хувилбар
            $table->boolean('required_update')->default(0);       // 1 бол шинэчлэхгүй бол орох боломжгүй
            $table->timestamp('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('deleted_at', 0);
            $table->unique(['version', 'platform_type']);
        });

        Schema::create('app_version_config', function (Blueprint $table) {
            $table->id();
            $table->string('playstore_link', 255)->nullable();
            $table->string('appstore_link', 255)->nullable();
            $table->timestamp('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        foreach (['android', 'ios'] as $platform) {
            DB::table('app_version')->insert(['version' => '1.0.0+1', 'platform_type' => $platform]);
        }
        DB::table('app_version_config')->insert(['playstore_link' => '', 'appstore_link' => '']);
    }

    public function down()
    {
        Schema::dropIfExists('app_version_config');
        Schema::dropIfExists('app_version');
    }
}
