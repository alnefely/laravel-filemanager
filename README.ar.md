<div dir="rtl">

<p align="center"><img src="docs/images/logo_vertical_colored.png" width="200" alt="Laravel Filemanager"></p>

<p align="center">
  <a href="README.md">English</a> · <b>العربية</b>
</p>

# مدير الملفات لـ Laravel

مكتبة لإدارة الملفات والصور داخل مشاريع Laravel. يقدر المستخدم يرفع الملفات ويتصفحها ويغيّر أسماءها وينقلها ويقصّ الصور ويغيّر مقاسها ويحذفها، وبعدين يختار ملف (أو أكثر) يستخدمه في محرر نصوص أو حقل في فورم أو كود JavaScript خاص بيك.

المستودع ده نسخة مطوَّرة (fork) من [UniSharp/laravel-filemanager](https://github.com/UniSharp/laravel-filemanager). بيحافظ على نفس اسم الحزمة والـ namespace وطريقة الاستخدام، وبيضيف إصلاحات أمنية وواجهة جديدة متجاوبة وشرح كامل.

![الواجهة على الكمبيوتر](docs/images/screenshot-desktop.jpg)

<p align="center">
  <img src="docs/images/screenshot-rtl.jpg" width="520" alt="الواجهة بالعربي">
  &nbsp;
  <img src="docs/images/screenshot-phone.jpg" width="260" alt="الواجهة على الموبايل">
</p>

## المحتويات

1. [المميزات](#المميزات)
2. [المتطلبات](#المتطلبات)
3. [التثبيت](#التثبيت)
4. [الروابط والصلاحيات](#الروابط-والصلاحيات)
5. [الاستخدام داخل مشروعك](#الاستخدام-داخل-مشروعك)
6. [شرح الإعدادات](#شرح-الإعدادات)
7. [المجلد الخاص والمجلد المشترك](#المجلد-الخاص-والمجلد-المشترك)
8. [الأحداث (Events)](#الأحداث-events)
9. [التخصيص](#التخصيص)
10. [الحماية](#الحماية)
11. [التحديث](#التحديث)
12. [التطوير على المكتبة](#التطوير-على-المكتبة)
13. [حل المشاكل الشائعة](#حل-المشاكل-الشائعة)
14. [الشكر والترخيص](#الشكر-والترخيص)

## المميزات

* رفع الملفات بالسحب والإفلات أو من نافذة الاختيار، مع فحص الحجم والنوع والامتداد.
* قسمين منفصلين: ملفات وصور، وكل قسم له مجلد خاص.
* مجلد خاص لكل مستخدم، ومجلد مشترك للجميع.
* قص الصور وتغيير مقاسها، وضغطها تلقائيًا عند الرفع (اختياري) باستخدام GD أو Imagick.
* عرض شبكي أو قائمة، بحث فوري، ترتيب بالاسم أو التاريخ، تقسيم صفحات، وتحميل الصور المصغّرة عند ظهورها فقط.
* تحديد أكثر من ملف، مع شريط أوامر سفلي (معاينة، تنزيل، نقل، حذف، تأكيد).
* اختصارات لوحة المفاتيح: `Space` للتحديد، `Enter` للتأكيد، `Delete` للحذف، `Escape` لإلغاء التحديد.
* تشتغل على الموبايل والتابلت والكمبيوتر، وشجرة المجلدات بتتحول لقائمة جانبية منزلقة على الشاشات الصغيرة.
* اتجاه من اليمين لليسار للعربي والعبري والفارسي والأردو.
* تشتغل مع أي قرص تخزين في Laravel (محلي، S3، …).
* تتربط مع CKEditor وTinyMCE وSummernote، أو كزرار مستقل، أو داخل iframe.
* أحداث (Events) قبل وبعد كل تعديل، للتسجيل أو المزامنة أو قواعد خاصة.
* 35 لغة جاهزة.

## المتطلبات

| المتطلب | الإصدار / ملاحظة |
| --- | --- |
| PHP | ‎8.1 أو أحدث |
| Laravel | من 6 إلى 13 |
| إضافات PHP | ‏`fileinfo` و`exif`، و`gd` **أو** `imagick` |
| intervention/image | ‎3.11.3 أو أحدث وأقل من 5 (بيتثبت تلقائيًا) |

## التثبيت

### الخطوة 1: تثبيت الحزمة

الحزمة بتتثبّت مباشرة من مستودع GitHub ده (مش موجودة على Packagist). ضيف المستودع في ملف `composer.json` الخاص بمشروعك:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/alnefely/laravel-filemanager" }
]
```

أو خلّي Composer يضيفه لك بالأمر ده:

```bash
composer config repositories.laravel-filemanager vcs https://github.com/alnefely/laravel-filemanager
```

وبعدين نفّذ:

```bash
composer require alnefely/laravel-filemanager:^3.0
```

واتأكد إنها اتثبتت من مستودعك:

```bash
composer show alnefely/laravel-filemanager
```

سطر `source` لازم يكون فيه `github.com/alnefely`.

ملاحظات:

* `‎^3.0` معناها: ثبّت آخر إصدار من 3.x (زي `v3.0.0`). استخدم `dev-master` بس لو عايز آخر تعديلات لسه ما نزلتش في إصدار.
* الحزمة معلنة إنها بديل لـ `unisharp/laravel-filemanager`، فمش هينفع الاتنين يتثبتوا مع بعض. لو مشروعك فيه الأصلية، شيلها الأول: `composer remove unisharp/laravel-filemanager`.
* الـ namespace في الكود فاضل `UniSharp\LaravelFilemanager`، فالكود والإعدادات والروابط اللي عندك هتفضل شغالة زي ما هي.
* الملفات بتتحط في `vendor/alnefely/laravel-filemanager`.

الـ Service Provider بيتسجّل تلقائيًا. لو إصدار Laravel قديم جدًا ومفيهوش التسجيل التلقائي، ضيف `UniSharp\LaravelFilemanager\LaravelFilemanagerServiceProvider::class` في `providers` داخل `config/app.php`.

### الخطوة 2: نشر ملف الإعدادات والملفات العامة

```bash
php artisan vendor:publish --tag=lfm_config
php artisan vendor:publish --tag=lfm_public
```

| الوسم (tag) | بينسخ إيه | فين |
| --- | --- | --- |
| `lfm_config` | ملف الإعدادات | `config/lfm.php` |
| `lfm_public` | ملفات CSS وJS والصور (**ضروري**) | `public/vendor/laravel-filemanager` |
| `lfm_view` | ملفات Blade (اختياري، للتعديل عليها) | `resources/views/vendor/laravel-filemanager` |
| `lfm_lang` | ملفات الترجمة (اختياري) | `resources/lang/vendor/laravel-filemanager` |
| `lfm_handler` | مثال لتسمية المجلد الخاص (اختياري) | `app/Handlers/LfmConfigHandler.php` |

> بعد أي تحديث للحزمة، انشر الملفات العامة تاني مع `--force` علشان المتصفح ياخد آخر نسخة من CSS وJS:
> `php artisan vendor:publish --tag=lfm_public --force`

### الخطوة 3: إتاحة الملفات المرفوعة للمتصفح

مع القرص الافتراضي `public`، اربط مجلد التخزين بمجلد `public`:

```bash
php artisan storage:link
```

واضبط `APP_URL` في ملف `.env` على نفس العنوان اللي بتفتح بيه الموقع (بالبورت)، وإلا روابط الصور هتكون غلط:

```dotenv
APP_URL=http://localhost:8000
```

### الخطوة 4: افتح مدير الملفات

سجّل دخول في موقعك وافتح `/filemanager`. الروابط محتاجة مستخدم مسجّل دخول، فلازم مشروعك يكون فيه صفحة تسجيل دخول (زي Laravel Breeze أو Jetstream). الصور بتتحفظ في `storage/app/public/photos/…` وباقي الملفات في `storage/app/public/files/…`.

## الروابط والصلاحيات

الحزمة بتسجّل الروابط بنفسها افتراضيًا:

* البادئة: من `url_prefix` في الإعدادات (الافتراضي `filemanager`)
* الـ middleware: من `middlewares` في الإعدادات (الافتراضي `['web', 'auth']`)

يعني اللي سجّل دخول بس هو اللي يقدر يفتحه. لو عايز تقصره على فئة معينة (مثلًا المدير بس)، عدّل `middlewares`:

```php
'middlewares' => ['web', 'auth', 'can:manage-files'],
```

### لو عايز تسجّل الروابط بنفسك

خلّي `use_package_routes` بـ `false` وضيف المجموعة دي في `routes/web.php`:

```php
use UniSharp\LaravelFilemanager\Lfm;

Route::group(['prefix' => 'laravel-filemanager', 'middleware' => ['web', 'auth']], function () {
    Lfm::routes();
});
```

كل الأمثلة تحت بتستخدم `/filemanager`. لو غيّرت البادئة، غيّرها كمان في إعدادات المحرر.

### قائمة الروابط

| الطريقة | المسار | الوظيفة |
| --- | --- | --- |
| GET | `/` | صفحة مدير الملفات |
| GET | `/jsonitems` | محتويات مجلد |
| GET | `/folders` | شجرة المجلدات |
| GET / POST | `/upload` | رفع الملفات |
| POST | `/newfolder` | إنشاء مجلد |
| POST | `/rename` | تغيير الاسم |
| GET، POST | `/move`، `/domove` | نافذة النقل / تنفيذ النقل |
| POST | `/delete` | الحذف |
| GET، POST | `/crop`، `/cropimage`، `/cropnewimage` | نافذة القص / القص / القص في نسخة جديدة |
| GET، POST | `/resize`، `/doresize`، `/doresizenew` | نافذة تغيير المقاس / التنفيذ / في نسخة جديدة |
| GET | `/download` | تنزيل ملف |
| GET | `/errors` | مشاكل في إعداد السيرفر |
| GET | `/demo` | صفحة تجربة الربط (شوف `enable_demo`) |

أي رابط بيعدّل ملفات بيستخدم `POST` ومحتاج رمز CSRF الخاص بـ Laravel. الواجهة الجاهزة بتبعته تلقائيًا.

## الاستخدام داخل مشروعك

كل طرق الربط بتفتح `/filemanager` ومعاها `type` باسم قسم من `folder_categories`. المفرد والجمع الاتنين شغالين (`image` أو `Images`)، ولو النوع مش موجود أو مش معروف بيتستخدم قسم `file`.

في صفحة جاهزة فيها كل طرق الربط: [`resources/views/demo.blade.php`](resources/views/demo.blade.php). فعّل `enable_demo` وافتح `/filemanager/demo` علشان تجربها.

### زرار مستقل (حقل في فورم)

بيحط رابط الملف المختار في حقل، ويعرض معاينة للصورة.

```html
<div class="input-group">
  <button id="lfm" type="button" data-input="thumbnail" data-preview="holder" class="btn btn-primary">
    اختيار
  </button>
  <input id="thumbnail" class="form-control" type="text" name="filepath">
</div>
<div id="holder" style="margin-top:15px;max-height:100px;"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/vendor/laravel-filemanager/js/stand-alone-button.js"></script>
<script>
  $('#lfm').filemanager('image');                         // أو 'file'
  // $('#lfm').filemanager('image', { prefix: '/laravel-filemanager' }); // لو البادئة مختلفة
</script>
```

لو اخترت أكتر من ملف، الروابط بتتجمع مفصولة بفاصلة، وبتظهر معاينة لكل ملف.

### JavaScript عادي (من غير jQuery)

```js
function openFilemanager(type, onPick) {
  window.open('/filemanager?type=' + type, 'FileManager', 'width=900,height=600');
  window.SetUrl = function (items) {      // بتتنفذ لما المستخدم يضغط تأكيد
    onPick(items);                        // items: [{ url, name, thumb_url, ... }]
  };
}

openFilemanager('Images', function (items) {
  console.log(items.map(i => i.url));
});
```

### CKEditor 4

```html
<textarea id="editor" name="content"></textarea>
<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
  CKEDITOR.replace('editor', {
    filebrowserImageBrowseUrl: '/filemanager?type=Images',
    filebrowserImageUploadUrl: '/filemanager/upload?type=Images&_token={{ csrf_token() }}',
    filebrowserBrowseUrl: '/filemanager?type=Files',
    filebrowserUploadUrl: '/filemanager/upload?type=Files&_token={{ csrf_token() }}'
  });
</script>
```

### TinyMCE 5 / 6

```html
<textarea class="my-editor" name="content"></textarea>
<script src="/path-to/tinymce.min.js"></script>
<script>
  tinymce.init({
    selector: 'textarea.my-editor',
    relative_urls: false,
    plugins: 'image link media',
    toolbar: 'undo redo | bold italic | link image media',
    file_picker_callback: function (callback, value, meta) {
      var url = '/filemanager?editor=' + meta.fieldname
              + '&type=' + (meta.filetype === 'image' ? 'Images' : 'Files');

      tinymce.activeEditor.windowManager.openUrl({
        url: url,
        title: 'Filemanager',
        width: window.innerWidth * 0.8,
        height: window.innerHeight * 0.8,
        onMessage: function (api, message) {
          callback(message.content);
        }
      });
    }
  });
</script>
```

لـ TinyMCE 4 وSummernote شوف [docs/integration.md](docs/integration.md) (وبدّل `/laravel-filemanager` بالبادئة بتاعتك).

### داخل iframe

```html
<iframe src="/filemanager?type=Images" style="width:100%;height:500px;border:0"></iframe>
```

## شرح الإعدادات

كل الإعدادات في `config/lfm.php`. لو ملف الإعدادات المنشور عندك ناقصه مفتاح، بتتستخدم القيمة الافتراضية من الحزمة.

### الروابط

| المفتاح | الافتراضي | المعنى |
| --- | --- | --- |
| `use_package_routes` | `true` | تسجيل الروابط تلقائيًا. |
| `middlewares` | `['web', 'auth']` | الـ middleware على روابط الحزمة. |
| `url_prefix` | `'filemanager'` | بادئة الروابط. |
| `enable_demo` | زي `APP_DEBUG` | إظهار صفحة `/demo`. اقفلها على السيرفر الحقيقي. |

### المجلدات

| المفتاح | الافتراضي | المعنى |
| --- | --- | --- |
| `allow_private_folder` | `true` | مجلد خاص لكل مستخدم. |
| `private_folder_name` | `ConfigHandler::class` | الكلاس اللي الدالة `userField()` فيه بترجع اسم المجلد الخاص (رقم المستخدم افتراضيًا). |
| `allow_shared_folder` | `true` | إظهار مجلد مشترك للجميع. |
| `shared_folder_name` | `'shares'` | اسم المجلد المشترك. |
| `folder_categories` | `file` و`image` | الأقسام، شرحها تحت. |

كل قسم فيه:

| المفتاح | المعنى |
| --- | --- |
| `folder_name` | اسم المجلد على القرص (`files`، `photos`). |
| `startup_view` | طريقة العرض في البداية: `grid` أو `list`. |
| `max_size` | أقصى حجم للرفع بالكيلوبايت. |
| `thumb`، `thumb_width`، `thumb_height` | إعدادات الصور المصغّرة للقسم. |
| `valid_mime` | أنواع الملفات المسموحة (MIME). |

### التخزين والرفع

| المفتاح | الافتراضي | المعنى |
| --- | --- | --- |
| `disk` | `'public'` | قرص التخزين في Laravel. |
| `temporary_url_duration` | `30` | مدة الروابط المؤقتة بالدقايق (للأقراص السحابية الخاصة). |
| `s3_acls_disabled` | `false` | خليه `true` لو الـ bucket في S3 مقفول فيه الـ ACL. |
| `paginator.perPage` | `30` | عدد العناصر في الصفحة. |
| `rename_file` | `false` | إعطاء الملف المرفوع اسم عشوائي فريد. |
| `rename_duplicates` | `false` | إضافة رقم للاسم بدل رفض الرفع لو الاسم موجود. |
| `alphanumeric_filename` | `false` | استبدال أي حرف مش إنجليزي أو رقم في اسم الملف. |
| `alphanumeric_directory` | `false` | رفض أسماء المجلدات اللي فيها حروف غير إنجليزية أو أرقام. |
| `convert_to_alphanumeric` | `false` | تحويل الأسماء لحروف إنجليزية. |
| `over_write_on_duplicate` | `false` | استبدال الملف القديم لو بنفس الاسم. |
| `should_validate_size` | `false` | تطبيق `max_size`. |
| `should_validate_mime` | `true` | تطبيق `valid_mime`. |
| `should_validate_extension_matches_mime` | `true` | لازم الامتداد يطابق نوع الملف الحقيقي. |
| `disallowed_mimetypes` | `text/x-php`، `text/html`، `image/svg+xml` | أنواع مرفوضة دايمًا. |
| `disallowed_extensions` | `php`، `html`، `svg`، `svgz` | امتدادات مرفوضة دايمًا. |
| `php_ini_overrides` | `memory_limit => 256M` | إعدادات PHP وقت الرفع ومعالجة الصور. |

### الصور

| المفتاح | الافتراضي | المعنى |
| --- | --- | --- |
| `intervention_driver` | `'gd'` | ‏`gd` أو `imagick`. |
| `should_create_thumbnails` | `true` | إنشاء صور مصغّرة. |
| `thumb_folder_name` | `'thumbs'` | مجلد الصور المصغّرة. |
| `raster_mimetypes` | jpeg، pjpeg، png | الأنواع اللي بيتعمل لها صور مصغّرة. |
| `thumb_img_width` / `thumb_img_height` | `200` | مقاس الصورة المصغّرة بالبكسل. |
| `max_image_dimension` | `10000` | أقصى عرض أو ارتفاع في القص وتغيير المقاس. |
| `optimize_uploaded_images` | مقفول | تحويل وضغط وتصغير الصور عند الرفع (`format`، `quality`، `max_width`، `max_height`، `progressive`، `keep_original_when_larger`، `mimetypes`). |

### العرض

| المفتاح | الافتراضي | المعنى |
| --- | --- | --- |
| `item_columns` | name، url، time، icon، … | البيانات اللي بترجع لكل عنصر. |
| `is_reverse_view` | `false` | عكس الترتيب الافتراضي. |
| `file_type_array` | pdf، docx، … | الأسماء اللي بتظهر لأنواع الملفات. |

تفاصيل أكتر لكل إعداد (بالإنجليزي): [docs/config.md](docs/config.md).

## المجلد الخاص والمجلد المشترك

بالإعدادات الافتراضية، كل مستخدم بيشوف:

* مجلده الخاص، واسمه رقم المستخدم (`photos/5/`)
* والمجلد المشترك (`photos/shares/`)

ومش هيقدر يفتح أي مجلد برّه الاتنين دول.

لو عايز تسمّي المجلد الخاص بطريقة تانية (مثلًا باسم الفريق)، انشر الـ handler:

```bash
php artisan vendor:publish --tag=lfm_handler
```

وعدّل `app/Handlers/LfmConfigHandler.php`:

```php
namespace App\Handlers;

class LfmConfigHandler extends \UniSharp\LaravelFilemanager\Handlers\ConfigHandler
{
    public function userField()
    {
        return 'team-' . auth()->user()->team_id;
    }
}
```

وخلّي الإعدادات تشاور عليه:

```php
'private_folder_name' => App\Handlers\LfmConfigHandler::class,
```

## الأحداث (Events)

الحزمة بتطلق حدث قبل كل تعديل (`…Is…ing`) وحدث بعده (`…Was…ed`).

| النوع | الأحداث |
| --- | --- |
| ملف | `FileIsUploading`، `FileWasUploaded`، `FileIsRenaming`، `FileWasRenamed`، `FileIsMoving`، `FileWasMoving`، `FileIsDeleting`، `FileWasDeleted` |
| صورة | `ImageIsUploading`، `ImageWasUploaded`، `ImageIsRenaming`، `ImageWasRenamed`، `ImageIsResizing`، `ImageWasResized`، `ImageIsCropping`، `ImageWasCropped`، `ImageIsDeleting`، `ImageWasDeleted` |
| مجلد | `FolderIsCreating`، `FolderWasCreated`، `FolderIsRenaming`، `FolderWasRenamed`، `FolderIsMoving`، `FolderWasMoving`، `FolderIsDeleting`، `FolderWasDeleted` |

كلها في الـ namespace ‏`UniSharp\LaravelFilemanager\Events`. مثال:

```php
use Illuminate\Support\Facades\Event;
use UniSharp\LaravelFilemanager\Events\ImageWasUploaded;

Event::listen(function (ImageWasUploaded $event) {
    logger()->info('Uploaded: ' . $event->path());
});
```

تفاصيل كل حدث: [docs/events.md](docs/events.md).

## التخصيص

### الشكل والألوان

الواجهة متنسّقة في `public/vendor/laravel-filemanager/css/lfm.css` (بعد النشر). الألوان متعرّفة كمتغيرات CSS في أول الملف، فتقدر تغيّر الشكل كله بإنك تعيد تعريفها في ملف CSS خاص بيك:

```css
:root {
  --lfm-surface: #E9EDF1;   /* خلفية الصفحة */
  --lfm-paper:   #FFFFFF;   /* اللوحات والكروت */
  --lfm-ink:     #1E2A36;   /* النص الأساسي والزرار الرئيسي */
  --lfm-slate:   #5D6B79;   /* النص الثانوي */
  --lfm-rule:    #D3DAE1;   /* الحدود */
  --lfm-marker:  #F2A007;   /* التحديد وزرار التأكيد */
  --lfm-danger:  #B8402D;   /* الحذف */
}
```

الخط المستخدم IBM Plex Sans وIBM Plex Sans Arabic، وبيتحمّل بس للحروف اللي الصفحة محتاجاها.

### مكتبات الواجهة

الصفحة بتحمّل المكتبات دي من CDN ‏jsDelivr، وكل واحدة معاها بصمة تحقق:

| المكتبة | الإصدار | استخدامها |
| --- | --- | --- |
| jQuery | 3.7.1 | سلوك الصفحة |
| Bootstrap (CSS + JS) | 5.3.8 | النوافذ، قائمة الترتيب، عرض الصور؛ ونسخة RTL للغات اليمين لليسار |
| Font Awesome Free | 6.7.2 | الأيقونات |
| Cropper.js | 1.6.2 | شاشة القص |
| Dropzone | 5.9.3 | الرفع |

شاشة تغيير المقاس مش محتاجة أي مكتبة. لو السيرفر مش بيوصل للـ CDN، انشر ملفات العرض وغيّر الروابط دي لنسخ محلية.

### ملفات العرض (Views)

```bash
php artisan vendor:publish --tag=lfm_view
```

الصفحة الرئيسية هي `resources/views/vendor/laravel-filemanager/index.blade.php`. لو عدّلت فيها، حافظ على الـ ids اللي `script.js` بيعتمد عليها (`#content`، `#tree`، `#nav-buttons`، `#actions`، `#upload`، …).

### الترجمة

```bash
php artisan vendor:publish --tag=lfm_lang
```

عدّل `resources/lang/vendor/laravel-filemanager/<اللغة>/lfm.php`. الواجهة بتتبع `app()->getLocale()`. لإضافة لغة جديدة انسخ مجلد `en` وترجمه.

تفاصيل أكتر: [docs/customization.md](docs/customization.md).

## الحماية

النسخة دي فيها تقوية للحماية عن الحزمة الأصلية. اللي بيحصل تلقائيًا:

* اللي سجّل دخول بس يقدر يفتح مدير الملفات (`auth` افتراضيًا).
* كل عملية بتعدّل ملفات بتستخدم `POST` مع رمز CSRF.
* المستخدم مش هيقدر يوصل لمجلدات برّه مجلده الخاص والمشترك، والأسماء اللي فيها `/` أو `\` أو `..` بتترفض.
* الملفات التنفيذية والسكربتات مرفوضة: `.php` وأشكاله، `.phar`، `.html`، `.htaccess`، `.ini`، SVG وغيرها. وتغيير الاسم لامتداد زي دول مرفوض كمان.
* لازم الامتداد يطابق محتوى الملف الحقيقي، فملف PHP متسمّي `.jpg` بيترفض.
* مقاسات القص وتغيير المقاس محدودة بـ `max_image_dimension` علشان السيرفر ميقعش من استهلاك الذاكرة.
* رسائل الخطأ بتتعرض بأمان (escaped).
* المكتبات الخارجية بتتحمّل مع بصمة تحقق (SRI).

اللي لسه عليك:

* قصّر الوصول أكتر لو مش كل المستخدمين المفروض يديروا الملفات (`middlewares`).
* خلّي `enable_demo` مقفول على السيرفر الحقيقي.
* متضيفش `php` أو `html` أو `svg` في `valid_mime` ومتشيلهمش من قوائم الرفض.
* لو تقدر، اعرض الملفات المرفوعة من دومين أو قرص منفصل مفيهوش تشغيل سكربتات.

## التحديث

* لو جاي من الحزمة الأصلية أو من نسخة أقدم: اقرأ [docs/upgrade.md](docs/upgrade.md).
* علشان تاخد إصدار أحدث من 3.x: ‏`composer update alnefely/laravel-filemanager`.
* بعد كل تحديث نفّذ:

```bash
php artisan vendor:publish --tag=lfm_public --force
php artisan view:clear
```

* لو كنت ناشر ملفات العرض قبل كده، انشرها تاني (`--tag=lfm_view --force`) وطبّق تعديلاتك عليها من جديد، لأن الواجهة اتكتبت من الأول (Bootstrap 5، وشاشات قص وتغيير مقاس جديدة).

## التطوير على المكتبة

### تقسيم الملفات

```
config/lfm.php                  الإعدادات الافتراضية
public/css/lfm.css              تنسيق الواجهة (متغيرات الألوان في أوله)
public/js/script.js             سلوك الواجهة
public/js/stand-alone-button.js إضافة jQuery لحقول الفورم
resources/views/                ملفات Blade: ‏index (الصفحة الرئيسية)، crop، resize، move، tree، demo
resources/lang/                 الترجمات
src/Lfm.php                     الأساس: المسارات، الإعدادات، تعريف الروابط، فحص المجلدات
src/LfmPath.php                 التعامل مع مسار: عرض، رفع، إنشاء، حذف
src/LfmItem.php                 ملف أو مجلد واحد كما يظهر في الواجهة
src/LfmStorageRepository.php    غلاف لقرص التخزين في Laravel
src/LfmUploadValidator.php      فحص الرفع (الحجم، النوع، الامتداد، الاسم)
src/Services/ImageService.php   الصور المصغّرة، القص، تغيير المقاس، الضغط
src/Controllers/                كنترولر لكل عملية
src/Middlewares/                CreateDefaultFolder وMultiUser
src/Events/                     الأحداث
src/Handlers/                   تسمية المجلد الخاص
tests/                          اختبارات PHPUnit
docs/                           الشرح التفصيلي
```

### تشغيل الاختبارات

```bash
composer install
vendor/bin/phpunit
```

لتشغيل ملف واحد: `vendor/bin/phpunit tests/LfmPathSecurityTest.php`.
الاختبارات `LfmPathTest` و`LfmTest` و`LfmUploadValidatorTest` محتاجة Laravel كامل (`composer require --dev laravel/framework`)، والباقي بيشتغل بمكتبات الحزمة نفسها.

تنسيق الكود PSR-2: ‏`vendor/bin/phpcs --standard=PSR2 src`.

### التعديل على الواجهة

1. ثبّت الحزمة في مشروع Laravel كـ path repository علشان التعديلات تظهر على طول:

   ```json
   "repositories": [{ "type": "path", "url": "../laravel-filemanager" }]
   ```

2. عدّل الملفات اللي في `public/` و`resources/views/` داخل الحزمة.
3. انشر الملفات العامة تاني: `php artisan vendor:publish --tag=lfm_public --force`.
4. جرّب على مقاس الكمبيوتر والتابلت والموبايل، وبلغة من اليمين لليسار (`ar`).

### المساهمة

اشتغل على فرع منفصل، وضيف أو حدّث الاختبارات لأي تغيير في السلوك، وحدّث ملف README (باللغتين) ومجلد `docs/` لما تضيف إعداد أو تغيّر سلوك.

## حل المشاكل الشائعة

| المشكلة | الحل |
| --- | --- |
| الصفحة بتفتح من غير تنسيق | نفّذ `php artisan vendor:publish --tag=lfm_public --force`. |
| الصور مش ظاهرة | نفّذ `php artisan storage:link` واضبط `APP_URL` صح. |
| بيحوّلني لصفحة الدخول | الروابط عليها `auth`؛ سجّل دخول أو عدّل `middlewares`. |
| خطأ `Route [login] not defined` | مشروعك لسه مفيهوش صفحة تسجيل دخول. ثبّت نظام دخول (زي Laravel Breeze) أو عدّل `middlewares`. |
| خطأ 419 عند الحذف أو تغيير الاسم | رمز CSRF ناقص: انشر ملفات العرض تاني، أو ابعت `X-CSRF-TOKEN` من الكود بتاعك. |
| خطأ 404 على `/laravel-filemanager` | البادئة الافتراضية `/filemanager`؛ استخدمها أو غيّر `url_prefix`. |
| ملف سليم بيترفض عند الرفع | راجع `valid_mime` و`max_size`، وإن الامتداد مطابق لنوع الملف. |
| الصور الكبيرة بتفشل | زوّد `php_ini_overrides.memory_limit` أو غيّر `intervention_driver` لـ `imagick`. |
| صفحة `/filemanager/errors` فيها مشاكل | ثبّت إضافات PHP الناقصة اللي مكتوبة فيها. |

## الشكر والترخيص

* الحزمة الأصلية من [UniSharp](https://github.com/UniSharp) و[Trevor Sawler](https://github.com/tsawler)، ويديرها [Stream](https://github.com/streamtw) و[Youchen Lee](https://github.com/youchenlee) و[Willem Leuverink](https://github.com/gwleuverink).
* الشعار من تصميم [@mdnazmulhasan27771](https://github.com/mdnazmulhasan27771) (CC BY 4.0).
* معالجة الصور بمكتبة [Intervention Image](https://github.com/Intervention/image).
* مرخّصة بترخيص [MIT](LICENSE).

</div>
