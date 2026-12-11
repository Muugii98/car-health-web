<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

/// Firebase Cloud Messaging (FCM) — утасны push мэдэгдэл.
///
/// Токенууд `device_tokens` хүснэгтэд (`user_id`, `token`, `platform`) хадгалагдана.
/// Нэг хэрэглэгч хэд хэдэн утастай байж болно: бүх токен руу илгээнэ.
///
/// FCM тохируулаагүй (service account JSON байхгүй, `device_tokens` хүснэгт
/// үүсээгүй) үед ч захиалгын урсгал зогсохгүй: алдааг лог руу бичээд 0 буцаана.
class Push
{
    /// Service account файл болон SDK бэлэн эсэх.
    static function enabled(): bool
    {
        try {
            $file = (string) config('firebase.credentials.file');
            return $file !== '' && is_file($file) && class_exists(CloudMessage::class);
        } catch (Throwable $e) {
            return false;
        }
    }

    /// Нэг хэрэглэгчийн бүх төхөөрөмж рүү илгээнэ. Амжилттай илгээсэн тоог буцаана.
    static function toUser($userId, string $title, string $body, array $data = []): int
    {
        if (!$userId) return 0;
        return self::toUsers([(int) $userId], $title, $body, $data);
    }

    /// Хэд хэдэн хэрэглэгчийн төхөөрөмж рүү нэгэн зэрэг илгээнэ.
    static function toUsers(array $userIds, string $title, string $body, array $data = []): int
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if (!$userIds || !self::enabled()) return 0;

        try {
            $tokens = DB::table('device_tokens')
                ->whereIn('user_id', $userIds)->whereNull('deleted_at')
                ->pluck('token')->all();
        } catch (Throwable $e) {
            Log::warning('FCM: device_tokens уншиж чадсангүй: ' . $e->getMessage());
            return 0;
        }

        return self::send($tokens, $title, $body, $data);
    }

    /// Токенууд руу илгээнэ. Хүчингүй болсон токеныг `deleted_at`-аар хаана.
    static function send(array $tokens, string $title, string $body, array $data = []): int
    {
        $tokens = array_values(array_unique(array_filter($tokens)));
        if (!$tokens || !self::enabled()) return 0;

        $sent = 0;
        foreach (array_chunk($tokens, 500) as $chunk) {
            try {
                $message = CloudMessage::new()
                    ->withNotification(Notification::create($title, mb_strimwidth($body, 0, 160, '…')))
                    // Android 8+: сувгийн нэрийг ЗААХГҮЙ. Апп дотор суваг үүсээгүй
                    // бол Android мэдэгдлийг чимээгүй хаядаг. FCM-ийн үндсэн
                    // (`fcm_fallback_notification_channel`) сувгийг ашиглана.
                    ->withAndroidConfig(AndroidConfig::fromArray([
                        'priority' => 'high',
                        'notification' => ['sound' => 'default'],
                    ]))
                    ->withApnsConfig(ApnsConfig::fromArray([
                        'headers' => ['apns-priority' => '10'],
                        'payload' => ['aps' => ['sound' => 'default', 'badge' => 1]],
                    ]))
                    ->withData(array_map('strval', $data));

                $report = app('firebase.messaging')->sendMulticast($message, $chunk);
                $sent += $report->successes()->count();

                // Апп устгагдсан / токен солигдсон бол дахин илгээхгүй.
                foreach ($report->invalidTokens() as $token) {
                    self::forget($token);
                }
            } catch (Throwable $e) {
                Log::warning('FCM илгээж чадсангүй: ' . $e->getMessage());
            }
        }
        return $sent;
    }

    /// Токеныг идэвхгүй болгоно (бичлэгийг устгахгүй).
    static function forget(string $token): void
    {
        try {
            DB::table('device_tokens')->where('token', $token)
                ->update(['deleted_at' => now(), 'updated_at' => now()]);
        } catch (Throwable $e) {
            Log::warning('FCM: токен хааж чадсангүй: ' . $e->getMessage());
        }
    }
}
