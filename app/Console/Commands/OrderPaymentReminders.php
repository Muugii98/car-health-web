<?php

namespace App\Console\Commands;

use App\Support\OrderFlow;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/// Хэрэглэгч "Төлбөр хийлээ" дарснаас хойш (paid_at):
///   24 цаг — дэлгүүр баталгаажуулаагүй бол дэлгүүрт нэг удаа сануулга явуулна;
///   48 цаг — захиалгыг `disputed` болгож, хэрэглэгч ба дэлгүүрт мэдэгдэнэ.
/// Kernel-д цаг тутам ажиллана (серверт `php artisan schedule:run` cron шаардлагатай).
class OrderPaymentReminders extends Command
{
    protected $signature = 'orders:payment-reminders';
    protected $description = 'Шилжүүлгийн төлбөрийг дэлгүүр 24 цагт баталгаажуулаагүй бол сануулах, 48 цагт disputed болгох';

    const REMINDER_TYPE = 'payment_reminder';

    public function handle()
    {
        $disputed = 0;
        $reminded = 0;

        $late = DB::table('orders as o')
            ->join('shops as s', 's.id', '=', 'o.shop_id')
            ->where('o.status', OrderFlow::PAID_BY_USER)->whereNull('o.deleted_at')
            ->where('o.paid_at', '<=', Carbon::now()->subHours(48))
            ->select('o.id', 'o.status', 'o.user_id', 's.user_id as shop_user_id')->get();
        foreach ($late as $order) {
            DB::transaction(function () use ($order, &$disputed) {
                if (!OrderFlow::change($order, OrderFlow::DISPUTED, null)) return;
                $no = OrderFlow::no($order->id);
                OrderFlow::notify($order->shop_user_id, 'Төлбөр маргаантай боллоо',
                    $no . ' захиалгын төлбөрийг 48 цагийн дотор баталгаажуулаагүй тул маргаантай төлөвт шилжлээ. Дансаа шалгаад "Хүлээн авлаа" дарна уу.',
                    $order->id, 'payment');
                OrderFlow::notify($order->user_id, 'Төлбөр маргаантай боллоо',
                    'Дэлгүүр ' . $no . ' захиалгын төлбөрийг 48 цагийн дотор баталгаажуулаагүй байна. Бид шалгаж тантай холбогдоно.',
                    $order->id, 'payment');
                $disputed++;
            });
        }

        $due = DB::table('orders as o')
            ->join('shops as s', 's.id', '=', 'o.shop_id')
            ->where('o.status', OrderFlow::PAID_BY_USER)->whereNull('o.deleted_at')
            ->where('o.paid_at', '<=', Carbon::now()->subHours(24))
            ->whereNotExists(function ($q) {
                $q->from('notifications as n')->whereColumn('n.ref_id', 'o.id')
                    ->where('n.ref_type', 'order')->where('n.type', self::REMINDER_TYPE);
            })
            ->select('o.id', 'o.reference_code', 's.user_id as shop_user_id')->get();
        foreach ($due as $order) {
            OrderFlow::notify($order->shop_user_id, 'Төлбөр баталгаажуулна уу',
                OrderFlow::no($order->id) . ' захиалгын төлбөр (' . $order->reference_code . ') 24 цагаас дээш хүлээгдэж байна. '
                . 'Дансаа шалгаад "Хүлээн авлаа" дарна уу. 48 цаг хэтэрвэл маргаантай болно.',
                $order->id, self::REMINDER_TYPE);
            $reminded++;
        }

        $this->info("Сануулга: $reminded, маргаантай: $disputed");
        return 0;
    }
}
