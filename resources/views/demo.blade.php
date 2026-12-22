<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Laravel Filemanager: integration demo</title>
  <link rel="icon" type="image/png" href="{{ asset('vendor/laravel-filemanager/img/72px color.png') }}">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css" integrity="sha384-nRgPTkuX86pH8yjPJUAFuASXQSSl2/bBUiNV47vSYpKFxHJhbcrGnmlYpYJMeD7a" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.css">
  <style>
    .preview img { height: 5rem; margin: .5rem .5rem 0 0; border-radius: .25rem; }
  </style>
</head>
<body>
  <main class="container py-4">
    <h1 class="h2 mb-1">Integration demo</h1>
    <p class="text-body-secondary">Every way to use the file manager, on one page. Turn this page off in production with <code>'enable_demo' => false</code>.</p>

    <div class="row g-4">
      <section class="col-lg-6">
        <h2 class="h5">CKEditor 4</h2>
        <textarea name="ce" class="form-control"></textarea>
      </section>
      <section class="col-lg-6">
        <h2 class="h5">TinyMCE 6</h2>
        <textarea name="tm" class="form-control"></textarea>
      </section>
      <section class="col-lg-6">
        <h2 class="h5">Summernote</h2>
        <textarea id="summernote-editor" name="content"></textarea>
      </section>
      <section class="col-lg-6">
        <h2 class="h5">Stand-alone button (jQuery)</h2>
        <div class="input-group">
          <button id="lfm" type="button" data-input="thumbnail" data-preview="holder" class="btn btn-primary">
            <i class="fa-regular fa-image"></i> Choose image
          </button>
          <input id="thumbnail" class="form-control" type="text" name="filepath" aria-label="Chosen image URL">
        </div>
        <div id="holder" class="preview"></div>

        <h2 class="h5 mt-4">Stand-alone button (plain JavaScript)</h2>
        <div class="input-group">
          <button id="lfm2" type="button" data-input="thumbnail2" data-preview="holder2" class="btn btn-primary">
            <i class="fa-regular fa-file"></i> Choose file
          </button>
          <input id="thumbnail2" class="form-control" type="text" name="filepath2" aria-label="Chosen file URL">
        </div>
        <div id="holder2" class="preview"></div>
      </section>
      <section class="col-12">
        <h2 class="h5">Embedded</h2>
        <iframe src="{{ route('unisharp.lfm.show') }}?type=Images" title="File manager" style="width: 100%; height: 500px; border: 1px solid var(--bs-border-color); border-radius: .5rem;"></iframe>
      </section>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
  <script>
    // The real address of the file manager, whatever its prefix.
    var route_prefix = @json(route('unisharp.lfm.show'));
    var csrf_token = document.querySelector('meta[name="csrf-token"]').content;
  </script>

  <!-- CKEditor 4 -->
  <script src="https://cdn.jsdelivr.net/npm/ckeditor4@4.22.1/ckeditor.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/ckeditor4@4.22.1/adapters/jquery.js"></script>
  <script>
    $('textarea[name=ce]').ckeditor({
      height: 120,
      versionCheck: false,
      filebrowserImageBrowseUrl: route_prefix + '?type=Images',
      filebrowserImageUploadUrl: route_prefix + '/upload?type=Images&_token=' + encodeURIComponent(csrf_token),
      filebrowserBrowseUrl: route_prefix + '?type=Files',
      filebrowserUploadUrl: route_prefix + '/upload?type=Files&_token=' + encodeURIComponent(csrf_token)
    });
  </script>

  <!-- TinyMCE 6 -->
  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js"></script>
  <script>
    tinymce.init({
      selector: 'textarea[name=tm]',
      plugins: 'link image',
      toolbar: 'undo redo | bold italic | link image',
      menubar: false,
      promotion: false,
      relative_urls: false,
      height: 200,
      file_picker_callback: function (callback, value, meta) {
        var type = meta.filetype === 'image' ? 'Images' : 'Files';

        tinymce.activeEditor.windowManager.openUrl({
          url: route_prefix + '?editor=' + encodeURIComponent(meta.fieldname) + '&type=' + type,
          title: 'File manager',
          width: Math.round(window.innerWidth * 0.8),
          height: Math.round(window.innerHeight * 0.8),
          onMessage: function (api, message) {
            callback(message.content);
          }
        });
      }
    });
  </script>

  <!-- Stand-alone button (jQuery) -->
  <script>
    {!! \UniSharp\LaravelFilemanager\Lfm::inlineAsset('js/stand-alone-button.js') !!}
  </script>
  <script>
    $('#lfm').filemanager('image', { prefix: route_prefix });
  </script>

  <!-- Stand-alone button (plain JavaScript) -->
  <script>
    function lfm(id, type, options) {
      var button = document.getElementById(id);

      button.addEventListener('click', function () {
        var prefix = (options && options.prefix) ? options.prefix : '/filemanager';
        var target_input = document.getElementById(button.getAttribute('data-input'));
        var target_preview = document.getElementById(button.getAttribute('data-preview'));

        window.open(prefix + '?type=' + (type || 'file'), 'FileManager', 'width=1200,height=800');

        window.SetUrl = function (items) {
          target_input.value = items.map(function (item) { return item.url; }).join(',');
          target_input.dispatchEvent(new Event('change'));

          target_preview.innerHTML = '';
          items.forEach(function (item) {
            if (!item.thumb_url) {
              return; // files without a thumbnail get no preview
            }
            var img = document.createElement('img');
            img.src = item.thumb_url;
            img.alt = '';
            target_preview.appendChild(img);
          });
          target_preview.dispatchEvent(new Event('change'));
        };
      });
    }

    lfm('lfm2', 'file', { prefix: route_prefix });
  </script>

  <!-- Summernote -->
  <script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.js"></script>
  <script>
    $(function () {
      function openFilemanager(type, cb) {
        window.open(route_prefix + '?type=' + type, 'FileManager', 'width=1200,height=800');
        window.SetUrl = cb;
      }

      var LFMButton = function (context) {
        return $.summernote.ui.button({
          contents: '<i class="note-icon-picture"></i>',
          tooltip: 'Insert image from the file manager',
          click: function () {
            openFilemanager('image', function (items) {
              items.forEach(function (item) {
                context.invoke('insertImage', item.url);
              });
            });
          }
        }).render();
      };

      $('#summernote-editor').summernote({
        height: 160,
        toolbar: [['style', ['bold', 'italic']], ['insert', ['lfm', 'link']]],
        buttons: { lfm: LFMButton }
      });
    });
  </script>
</body>
</html>
