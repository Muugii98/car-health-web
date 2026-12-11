<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/// Шууд шилжүүлгийн захиалгын төлөв ба шилжилт.
///   pending       — хэрэглэгч санал баталгаажуулсан, шилжүүлэг хүлээгдэж байна
///   paid_by_user  — хэрэглэгч "Төлбөр хийлээ" дарсан
///   confirmed_paid— дэлгүүр "Хүлээн авлаа" дарсан
///   shipped       — хүргэлттэй захиалгыг дэлгүүр хүргэлтэнд гаргасан
///   completed     — хэрэглэгч бараагаа авснаа баталгаажуулсан
///   disputed      — дэлгүүр 48 цагт баталгаажуулаагүй (систем)
///   cancelled     — цуцлагдсан
/// Хуучин захиалгууд (paid → shipped → delivered) ShopRequestController@orderStatus-оор хэвээр явна.
class OrderFlow
{
    const PENDING = 'pending';
    const PAID_BY_USER = 'paid_by_user';
    const CONFIRMED_PAID = 'confirmed_paid';
    const SHIPPED = 'shipped';
    const COMPLETED = 'completed';
    const DISPUTED = 'disputed';
    const CANCELLED = 'cancelled';

    /// Хэн аль төлвөөс аль төлөвт шилжүүлж болох вэ.
    const TRANSITIONS = [
        'user' => [
            self::PENDING => [self::PAID_BY_USER],
            // Очиж авах захиалга: дэлгүүр хүлээлгэн өгсний дараа шууд дуусгана.
            self::CONFIRMED_PAID => [self::COMPLETED],
            // Хүргэлттэй захиалга: дэлгүүр хүргэлтэнд гаргасны дараа дуусгана.
            self::SHIPPED => [self::COMPLETED],
        ],
        'shop' => [
            self::PAID_BY_USER => [self::CONFIRMED_PAID],
            self::DISPUTED => [self::CONFIRMED_PAID],
            // Зөвхөн хүргэлттэй захиалгыг хүргэлтэнд гаргана (controller шалгана).
            self::CONFIRMED_PAID => [self::SHIPPED],
        ],
        'system' => [
            self::PAID_BY_USER => [self::DISPUTED],
        ],
    ];

    /// Төлөв шилжилтэд тохирох огнооны талбар.
    const TIMESTAMPS = [
        self::PAID_BY_USER => 'paid_at',
        self::CONFIRMED_PAID => 'confirmed_at',
        self::COMPLETED => 'completed_at',
    ];

    static function can(string $actor, string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$actor][$from] ?? [], true);
    }

    /// Төлвийг солиод лог бичнэ. Дуудагч нь transaction дотор дуудна.
    /// [$extra] — orders-д хамт хадгалах нэмэлт талбар (receipt_url гэх мэт).
    /// Зэрэг ирсэн хүсэлтэд давхар шилжихээс сэргийлж хуучин төлвөөр нь нөхцөл тавина.
    /// Шилжсэн бол true.
    static function change($order, string $to, $changedBy, array $extra = []): bool
    {
        $data = array_merge($extra, ['status' => $to]);
        if (isset(self::TIMESTAMPS[$to])) {
            $data[self::TIMESTAMPS[$to]] = Carbon::now();
        }
        if ($to === self::CONFIRMED_PAID) {
            $data['payment_status'] = 'paid';
        }
        $n = DB::table('orders')->where('id', $order->id)->where('status', $order->status)->update($data);
        if ($n === 0) return false;
        self::log($order->id, $order->status, $to, $changedBy);
        return true;
    }

    static function log($orderId, $from, $to, $changedBy)
    {
        DB::table('order_status_logs')->insert([
            'order_id' => $orderId,
            'from' => $from,
            'to' => $to,
            'changed_by' => $changedBy,
        ]);
    }

    /// Давтагдашгүй гүйлгээний утга: CH-48213.
    static function referenceCode(): string
    {
        do {
            $code = 'CH-' . random_int(10000, 99999);
        } while (DB::table('orders')->where('reference_code', $code)->exists());
        return $code;
    }

    /// Дэлгүүрийн банкны мэдээлэл бүрэн эсэх.
    static function hasBank($shop): bool
    {
        return !empty($shop->bank_name) && !empty($shop->bank_account) && !empty($shop->bank_account_name);
    }

    static function no($id): string
    {
        return '#' . str_pad($id, 5, '0', STR_PAD_LEFT);
    }

    static function notify($userId, string $title, string $body, $orderId, string $type = 'order')
    {
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'ref_type' => 'order',
            'ref_id' => $orderId,
        ]);

        // Утасны push (FCM). Тохируулаагүй бол чимээгүй алгасагдана, урсгал зогсохгүй.
        Push::toUser($userId, $title, $body, ['type' => $type, 'order_id' => (string) $orderId]);
    }
}
