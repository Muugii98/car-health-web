<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Car Health (сэлбэгийн зах зээл): хэрэглэгч сэлбэгийн хүсэлт илгээнэ,
 * дэлгүүрүүд үнийн санал өгнө, хэрэглэгч сонгож захиалж төлнө.
 * Хэрэглэгч/дэлгүүрийн эрхийг `users.role` + `roles` хүснэгтээр ялгана.
 */
class CreateCarHealthTables extends Migration
{
    private function stamps(Blueprint $table)
    {
        $table->timestamp('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        $table->softDeletes('deleted_at', 0);
    }

    public function up()
    {
        // ---- Машины каталог: үйлдвэрлэгч → загвар → үе ----
        Schema::create('car_makes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $this->stamps($table);
        });

        Schema::create('car_models', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('make_id');
            $table->string('name', 80);
            $this->stamps($table);
            $table->unique(['make_id', 'name']);
            $table->foreign('make_id')->references('id')->on('car_makes');
        });

        Schema::create('car_generations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('model_id');
            $table->string('name', 120);                         // "Prius 30"
            $table->string('frames', 255)->nullable();            // "ZVW30 / ZVW35"
            $table->unsignedSmallInteger('year_start')->nullable();
            $table->unsignedSmallInteger('year_end')->nullable();
            $table->string('engine', 80)->nullable();
            $table->string('fuel_type', 40)->default('Бензин');
            $this->stamps($table);
            $table->index('model_id');
            $table->foreign('model_id')->references('id')->on('car_models');
        });

        // ---- Сэлбэгийн ангилал, сэлбэг ----
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $this->stamps($table);
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name', 120);
            $table->string('hint', 160)->nullable();
            $table->string('icon', 60)->nullable();
            $table->text('positions')->nullable();                // JSON: ["Урд","Хойд"]
            $table->boolean('is_popular')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $this->stamps($table);
            $table->index('category_id');
            $table->foreign('category_id')->references('id')->on('categories');
        });

        // ---- Дэлгүүр ----
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');                        // эзэмшигч (users.id)
            $table->string('name', 150);
            $table->string('logo', 255)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->text('description')->nullable();
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->string('status', 30)->default('pending');     // pending|active|blocked
            $this->stamps($table);
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('shop_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('part_id')->nullable();
            $table->unsignedBigInteger('generation_id')->nullable();   // тохирох машин
            $table->string('name', 160);
            $table->string('car_label', 160)->nullable();
            $table->string('condition', 20)->default('new');           // new|used
            $table->unsignedInteger('price');                          // ₮
            $table->unsignedInteger('stock')->default(0);
            $table->string('warranty', 80)->nullable();
            $table->text('images')->nullable();                        // JSON
            $this->stamps($table);
            $table->index('shop_id');
            $table->foreign('shop_id')->references('id')->on('shops');
            $table->foreign('part_id')->references('id')->on('parts');
            $table->foreign('generation_id')->references('id')->on('car_generations');
        });

        // ---- Хэрэглэгчийн гараж, хаяг ----
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->unsignedBigInteger('generation_id')->nullable();   // каталогоос
            $table->string('name', 120);                               // custom машин бол гараар
            $table->string('year', 10)->nullable();
            $table->string('frame', 80)->nullable();
            $table->string('engine', 80)->nullable();
            $table->string('plate_number', 20)->nullable();
            $table->string('vin', 40)->nullable();
            $table->boolean('is_default')->default(false);
            $this->stamps($table);
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('generation_id')->references('id')->on('car_generations');
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('title', 100);
            $table->string('detail', 255);
            $table->boolean('is_default')->default(false);
            $this->stamps($table);
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users');
        });

        // ---- Сэлбэгийн хүсэлт ба үнийн санал ----
        Schema::create('part_requests', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->unsignedBigInteger('car_id')->nullable();
            $table->unsignedBigInteger('part_id')->nullable();
            $table->string('title', 160);                              // "Урд гэрэл, баруун тал"
            $table->string('position', 40)->nullable();
            $table->string('condition', 20)->default('any');           // any|new|used
            $table->text('note')->nullable();
            $table->string('location', 150)->nullable();
            $table->string('status', 30)->default('open');             // open|accepted|closed|cancelled
            $this->stamps($table);
            $table->index(['user_id', 'status']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('car_id')->references('id')->on('cars');
            $table->foreign('part_id')->references('id')->on('parts');
        });

        Schema::create('request_photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('request_id');
            $table->string('path', 255);
            $this->stamps($table);
            $table->index('request_id');
            $table->foreign('request_id')->references('id')->on('part_requests');
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('request_id');
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedInteger('price');
            $table->string('condition', 20)->default('new');
            $table->string('warranty', 80)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 30)->default('sent');             // sent|accepted|rejected|withdrawn
            $this->stamps($table);
            $table->unique(['request_id', 'shop_id']);
            $table->index('shop_id');
            $table->foreign('request_id')->references('id')->on('part_requests');
            $table->foreign('shop_id')->references('id')->on('shops');
            $table->foreign('product_id')->references('id')->on('shop_products');
        });

        // ---- Захиалга ба төлбөр ----
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('offer_id')->nullable();
            $table->unsignedBigInteger('address_id')->nullable();
            $table->unsignedInteger('amount');
            $table->string('status', 30)->default('pending');          // pending|paid|shipped|delivered|cancelled
            $table->string('payment_status', 30)->default('unpaid');   // unpaid|paid|refunded
            $this->stamps($table);
            $table->index(['user_id', 'status']);
            $table->index(['shop_id', 'status']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('shop_id')->references('id')->on('shops');
            $table->foreign('offer_id')->references('id')->on('offers');
            $table->foreign('address_id')->references('id')->on('addresses');
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('type', 30);                                // card|qpay|bank
            $table->string('label', 100)->nullable();
            $table->string('masked_number', 30)->nullable();
            $table->boolean('is_default')->default(false);
            $this->stamps($table);
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users');
        });

        // Хэтэвчийн хөдөлгөөн (цэнэглэлт, төлбөр, буцаалт)
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('type', 30);                                // top_up|payment|refund|payout
            $table->bigInteger('amount');                              // + орлого, - зарлага
            $table->string('provider', 30)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('status', 30)->default('success');          // pending|success|failed
            $this->stamps($table);
            $table->index(['user_id', 'created_at']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('order_id')->references('id')->on('orders');
        });

        // ---- Мэдэгдэл ----
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id');
            $table->string('type', 40)->nullable();                    // offer|order|payment|system
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('ref_type', 40)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $this->stamps($table);
            $table->index(['user_id', 'read_at']);
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down()
    {
        foreach ([
            'notifications', 'wallet_transactions', 'payment_methods', 'orders', 'offers',
            'request_photos', 'part_requests', 'addresses', 'cars', 'shop_products', 'shops',
            'parts', 'categories', 'car_generations', 'car_models', 'car_makes',
        ] as $t) {
            Schema::dropIfExists($t);
        }
    }
}
