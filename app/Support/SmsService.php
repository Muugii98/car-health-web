<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/// SMS илгээх удирдлага.
///
/// Одоогоор бодит SMS үйлчилгээ холбогдоогүй: SMS_PHONE_VERIFICATION_ENABLED
/// тохиргоо асаагүй үед код зөвхөн лог руу бичигдэнэ (туршилтын горим).
/// Түлхүүр авсны дараа send() дотор бодит API дуудлагыг холбоно; дууддаг тал
/// (AuthApiController) өөрчлөгдөх шаардлагагүй.
class SmsService
{
    /// Баталгаажуулах код илгээх. Туршилтын горимд лог руу бичээд true буцаана.
    public static function sendVerificationCode(string $phone, string $code): bool
    {
        $to = ltrim($phone, '+');
        $message = "Авто Сэлбэг баталгаажуулах код: {$code}";

        if (!config('services.sms.enabled', false)) {
            Log::info('[SMS туршилт] Баталгаажуулах код', [
                'phone' => $phone,
                'code' => $code,
                'message' => $message,
            ]);
            return true;
        }

        // TODO(sms): Бодит провайдерийн API-г энд холбоно.
        // Жишээ (Twilio): Http::withBasicAuth($sid, $token)->asForm()
        //   ->post('https://api.twilio.com/2010-04-01/Accounts/' . $sid . '/Messages.json', [
        //       'From' => config('services.sms.from'),
        //       'To' => '+976' . $to,
        //       'Body' => $message,
        //   ]);
        Log::warning('[SMS] Провайдер холбогдоогүй байна', ['phone' => $phone]);
        return false;
    }
}
