<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Апп-д харагдах агуулга (контент): Тусламж хэсгийн түгээмэл асуулт, холбоо барих мэдээлэл.
 *  type: faq | contact
 *  audience: user | shop | all   (хэнд харагдах)
 *  faq → title = асуулт, body = хариулт;  contact → title = шошго, body = утга, icon = call|sms
 */
class CreateContentsTable extends Migration
{
    public function up()
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->string('audience', 20)->default('all');
            $table->string('title', 255);
            $table->text('body')->nullable();
            $table->string('icon', 40)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamp('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('deleted_at', 0);
            $table->index(['type', 'audience', 'status']);
        });

        $faq = [
            ['user', 'Хүсэлт хэрхэн илгээх вэ?', 'Нүүр хуудсан дээрх "Хүсэлт илгээх" товчийг дарж сэлбэгийнхээ нэр, машинаа сонгоно. Дэлгүүрүүд танд үнийн санал ирүүлнэ.'],
            ['user', 'Үнийн саналыг хэрхэн сонгох вэ?', '"Миний хүсэлтүүд" хэсгээс саналуудыг харьцуулж, танд тохирохыг сонгон төлбөр хийнэ.'],
            ['user', 'Бонус оноо гэж юу вэ?', 'Захиалга бүрийн 1% бонус оноо болж хэтэвчинд тань хуримтлагдана.'],
            ['user', 'Хэтэвчээ хэрхэн цэнэглэх вэ?', 'Профайл хэсгийн "+ Цэнэглэх" товчийг дарж дүнгээ оруулна.'],
            ['shop', 'Санал хэрхэн илгээх вэ?', 'Нүүр хуудсан дээрх хүсэлтийг нээж "Санал илгээх" товчийг дараад үнээ оруулна.'],
            ['shop', 'Илгээсэн саналаа хаанаас харах вэ?', 'Нүүр хуудасны "Санал илгээсэн" таб дээр харагдана.'],
            ['shop', 'Бараагаа хэрхэн нэмэх вэ?', 'Профайл → Барааны жагсаалт хэсэгт "+ Бараа нэмэх" товчийг дарна.'],
            ['shop', 'Дэлгүүрийн мэдээллээ хэрхэн засах вэ?', 'Профайл → Дэлгүүрийн мэдээлэл хэсгээс нэр, байршил, тайлбараа шинэчилнэ.'],
        ];
        foreach ($faq as $i => [$audience, $q, $a]) {
            DB::table('contents')->insert([
                'type' => 'faq', 'audience' => $audience, 'title' => $q, 'body' => $a, 'sort' => $i + 1,
            ]);
        }

        DB::table('contents')->insert([
            ['type' => 'contact', 'audience' => 'all', 'title' => 'Утас', 'body' => '77001122', 'icon' => 'call', 'sort' => 1],
            ['type' => 'contact', 'audience' => 'all', 'title' => 'И-мэйл', 'body' => 'support@car-health.mn', 'icon' => 'sms', 'sort' => 2],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('contents');
    }
}
