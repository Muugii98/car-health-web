<?php

return [
    'landing' => 'ch',
    'local_agent' => true,
    'admin' => 'lambda',
    'theme' => 'default',
    'title' => 'Car Health',
    'subTitle' => 'Автомашины эрүүл мэнд, сэлбэгийн систем',
    'copyright' => 'Copyright ©' . date('Y') . ' Bits Team',
    // ?v= — хөтөч favicon-ийг удаан cache-лдаг тул айкон солих бүрт дугаарыг нэмэгдүүлнэ
    'favicon' => '/favicon.png?v=3',
    'bg' => '/assets/lambda/images/login-bg.jpg',
    'logo' => '/assets/lambda/images/logo.png',
    'logoText' => '',
    'super_url' => '/lambda/puzzle',
    'app_url' => '/admin',
    'has_language' => false,
    'default_language' => 'mn_MN',
    'role-redirects' => [
        [
            'role_id' => 1,
            'url' => '/lambda/puzzle',
        ],
        // Дэлгүүр (3) ба засварын газар (5) — админ самбарт нэвтэрнэ.
        // Lambda-ийн login (agent-laravel `AuthController@checkRole`) нь энд бичлэг байхгүй бол
        // `roles.permissions->default_menu`-ийг уншдаг. Дэлгүүрийн эрхэд тэр бичлэг байхгүй тул
        // нууц үг зөв байсан ч 401 Unauthorized буцаж, хөтөч «нууц үг буруу» гэж харуулдаг.
        // `/admin` руу оруулбал Vue router нь `#/dashboard` руу шилжүүлнэ (router.js guard).
        [
            'role_id' => 3,
            'url' => '/admin',
        ],
        [
            'role_id' => 5,
            'url' => '/admin',
        ],
    ],
    'user_data_fields' => [
        'id',
    ],
    'password_reset_time_out' => 30,
    'img_quality' => 80,
    'img_thumb_width' => 350,
    'img_width' => 1200,
    "data_form_custom_elements" => [
        [],
    ],
    "data_grid_custom_elements" => [],
    'static_words' => [
        'mn_MN' => [
            'title' => 'CH',
            'subtitle' => 'Lambda Platform',
            'login' => 'Нэвтрэх',
            'forgot' => 'Нууц үгээ мартсан?',
            'remember' => 'Энэ компьютерт сануулах',
            'loginTitle' => 'СИСТЕМД НЭВТРЭХ',
            'username' => 'Нэвтрэх нэр',
            'email' => 'И-мэйл',
            'password' => 'Нууц үг',
            'loginSuccess' => 'Амжилттай нэвтэрлээ. Түр хүлээнэ үү!',
            'loginError' => 'Уучлаарай, нэвтрэх үед алдаа гарлаа!!',
            'emailRequired' => 'И-мэйл хаяг аа оруулна уу',
            'forgotDescription' => 'И-мэйл хаягаа оруулаад нууц үг шинэчлэнэ үү',
            'sendPasswordResetCode' => 'Нууц үг солих код и-мэйлээр авах',
            'passwordConfirm' => 'Нууц үг баталгаажуулах',
            'userNotFound' => 'Хэрэгэлч олдсонгүй !!!',
            'codeSentError' => 'Нууц үг шинэчлэх код илгээх үед алдаа гарлаа!',
            'passwordReset' => 'НУУЦ ҮГ ШИНЭЧЛЭХ',
            'passwordResetCode' => 'Нууц үгээ сэргээх код',
            'passwordResetCodeSent' => 'Нууц үг шинэчлэх код амжилттай илгээгдлээ !',
            'passwordResetCodeRequired' => 'Нууц үг солих код  оруулаагүй байна !!!',
            'passwordResetSuccess' => 'Нууц үг амжилттай шинэчлэгдлээ !',
            'passwordConfirmError' => 'Нууц үг баталгаажуулалт таарсангүй !!!',
            'passwordResetCodeIncorrect' => 'Нууц үг сэргээх код буруу байна !!!',
            'passwordResetCodeTimeout' => 'Нууц үг сэргээх кодны хугацаа дууссан !!!',
            'noReply' => 'Энэхүү и-мэйл нь автоматаар илгээгдсэн учир хариу бичих шаардлагагүй.',
        ],
        'en_US' => [
            'title' => 'CH',
            'subtitle' => 'Lambda Platform',
            'login' => 'Login 1',
            'forgot' => 'Нууц үгээ мартсан?',
            'remember' => 'Энэ компьютерт сануулах',
            'loginTitle' => 'СИСТЕМД НЭВТРЭХ',
            'username' => 'Нэвтрэх нэр',
            'email' => 'И-мэйл',
            'password' => 'Нууц үг',
            'loginSuccess' => 'Амжилттай нэвтэрлээ. Түр хүлээнэ үү!',
            'loginError' => 'Уучлаарай, нэвтрэх үед алдаа гарлаа!!',
            'emailRequired' => 'И-мэйл хаяг аа оруулна уу',
            'forgotDescription' => 'И-мэйл хаягаа оруулаад нууц үг шинэчлэнэ үү',
            'sendPasswordResetCode' => 'Нууц үг солих код и-мэйлээр авах',
            'passwordConfirm' => 'Нууц үг баталгаажуулах',
            'userNotFound' => 'Хэрэгэлч олдсонгүй !!!',
            'codeSentError' => 'Нууц үг шинэчлэх код илгээх үед алдаа гарлаа!',
            'passwordReset' => 'НУУЦ ҮГ ШИНЭЧЛЭХ',
            'passwordResetCode' => 'Нууц үгээ сэргээх код',
            'passwordResetCodeSent' => 'Нууц үг шинэчлэх код амжилттай илгээгдлээ !',
            'passwordResetCodeRequired' => 'Нууц үг солих код  оруулаагүй байна !!!',
            'passwordResetSuccess' => 'Нууц үг амжилттай шинэчлэгдлээ !',
            'passwordConfirmError' => 'Нууц үг баталгаажуулалт таарсангүй !!!',
            'passwordResetCodeIncorrect' => 'Нууц үг сэргээх код буруу байна !!!',
            'passwordResetCodeTimeout' => 'Нууц үг сэргээх кодны хугацаа дууссан !!!',
            'noReply' => 'Энэхүү и-мэйл нь автоматаар илгээгдсэн учир хариу бичих шаардлагагүй.',
        ],
    ]
];

