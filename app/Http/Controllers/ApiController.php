<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ApiController extends Controller
{
    /// Ерөнхий зориулалттай файл байршуулах endpoint (Flutter апп яг энэ URL-г дуудна: POST /api/car-health/upload,
    /// multipart 'file' талбартай). Файлыг public/uploads дор хадгалаад,
    /// БҮРЭН URL буцаана (жишээ нь http://car-health.mn/uploads/xxx.jpg) —
    /// production дээр бодитоор ийм форматаар хадгалагдаж байгааг баталгаажуулсан.
    /// Flutter тал (Util.resolveImageUrl()) харуулахдаа энэ утга аль хэдийн
    /// http-ээр эхэлсэн эсэхийг шалгаад шаардлагатай үед л baseUrl нэмдэг тул
    /// хуучин (харьцангуй зам хадгалсан) болон энэ (бүрэн URL) өгөгдөл хоёулаа
    /// зөв харагдана.
    function upload()
    {
        if (!request()->hasFile('file')) {
            return response()->json(['status' => false, 'msg' => 'Файл олдсонгүй']);
        }

        $file = request()->file('file');
        if (!$file->isValid()) {
            return response()->json(['status' => false, 'msg' => 'Буруу файл']);
        }

        $directory = public_path('uploads');
        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $filename = uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return response()->json([
            'status' => true,
            'path' => url('uploads/' . $filename),
        ]);
    }

    /// important file search path delete uploads
    function deleteUploadFileToServer()
    {
        $path = request()->get('path');
        if ($path) {
            return File::delete(public_path() . $path);
        }
        return 'path not found';
    }

    /// POST /api/check-version  {platform_type: android|ios, version: "1.0.0+1"}
    /// Хариу: status=true бол үргэлжлүүлнэ; false бол {title, msg, link, update(1=заавал)}.
    function checkAppVersion()
    {
        $platform = request('platform_type');
        $control = DB::table('app_version_config')->first();
        $storeLink = $control ? ($platform == 'android' ? $control->playstore_link : $control->appstore_link) : '';

        $current = DB::table('app_version')->whereNull('deleted_at')
            ->where('version', request('version'))
            ->where('platform_type', $platform)
            ->first();

        if (!$current) {
            return response()->json([
                'status' => false,
                'title' => 'Хувилбар олдсонгүй',
                'msg' => 'Та шинэчлэлт хийх эсвэл аппликейшнээ устгаад дахиад суулгана уу',
                'link' => $storeLink,
                'update' => 1,
            ]);
        }
        // Store-ийн шалгалтад буй хувилбар (reviewer) — шууд нэвтрүүлнэ.
        if ($current->is_checking == 1) {
            return response()->json(['status' => true, 'is_checking' => 1]);
        }
        if ($current->is_accepted != 1) {
            return response()->json([
                'status' => false,
                'title' => 'Шинэчлэлт хийнэ үү!',
                'msg' => 'Энэ хувилбарыг ашиглах боломжгүй',
                'link' => $storeLink,
                'update' => 1,
            ]);
        }

        // Хамгийн сүүлийн (шалгалтад ороогүй, зөвшөөрөгдсөн) хувилбар
        $latest = DB::table('app_version')->whereNull('deleted_at')
            ->where('platform_type', $platform)
            ->where('is_checking', 0)->where('is_accepted', 1)
            ->get()
            ->sort(fn($a, $b) => version_compare(str_replace('+', '.', $a->version), str_replace('+', '.', $b->version)))
            ->last();

        if (!$latest || $latest->version === $current->version) {
            return response()->json(['status' => true]);
        }
        return response()->json([
            'status' => false,
            'title' => 'Шинэчлэлт хийнэ үү!',
            'msg' => 'Шинэ хувилбар гарсан байна',
            'link' => $storeLink,
            'update' => (int) $latest->required_update,
        ]);
    }
}
