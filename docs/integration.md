## Before you start

* The examples use the default address `/filemanager`. If you changed `url_prefix` in `config/lfm.php`, or set up your own routes, use that address instead.
* The page that opens the file manager must be on the same site, and the user must be signed in (the routes use the `web` and `auth` middleware).
* For a working example of every option, see `vendor/alnefely/laravel-filemanager/resources/views/demo.blade.php`.

In Blade, an easy way to get the address is:

```blade
<script>
  var route_prefix = "{{ url(config('lfm.url_prefix', 'filemanager')) }}";
</script>
```

## Editors

### CKEditor 4

```html
<textarea id="my-editor" name="content">{{ old('content') }}</textarea>

<script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
<script>
  CKEDITOR.replace('my-editor', {
    filebrowserImageBrowseUrl: '/filemanager?type=Images',
    filebrowserImageUploadUrl: '/filemanager/upload?type=Images&_token={{ csrf_token() }}',
    filebrowserBrowseUrl: '/filemanager?type=Files',
    filebrowserUploadUrl: '/filemanager/upload?type=Files&_token={{ csrf_token() }}'
  });
</script>
```

### CKEditor 5 (upload only)

CKEditor 5 has no file browser, but it can upload images to the file manager with its Simple upload adapter:

```js
ClassicEditor.create(document.querySelector('#my-editor'), {
  simpleUpload: {
    uploadUrl: '/filemanager/upload?type=Images',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
  }
});
```

The answer is `{"url": "..."}` on success and `{"error": {"message": "..."}}` on failure, as CKEditor 5 expects.

### TinyMCE 5, 6 and 7

```html
<textarea name="content" class="my-editor">{{ old('content') }}</textarea>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js"></script>
<script>
  tinymce.init({
    selector: 'textarea.my-editor',
    plugins: 'link image media',
    toolbar: 'undo redo | bold italic | link image media',
    relative_urls: false,
    file_picker_callback: function (callback, value, meta) {
      var type = meta.filetype === 'image' ? 'Images' : 'Files';
      var url = '/filemanager?editor=' + encodeURIComponent(meta.fieldname) + '&type=' + type;

      tinymce.activeEditor.windowManager.openUrl({
        url: url,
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
```

### TinyMCE 4

```js
tinymce.init({
  selector: 'textarea.my-editor',
  plugins: 'link image media',
  relative_urls: false,
  file_browser_callback: function (field_name, url, type) {
    var cmsURL = '/filemanager?field_name=' + field_name + '&type=' + (type === 'image' ? 'Images' : 'Files');

    tinyMCE.activeEditor.windowManager.open({
      file: cmsURL,
      title: 'File manager',
      width: window.innerWidth * 0.8,
      height: window.innerHeight * 0.8,
      resizable: 'yes',
      close_previous: 'no'
    });
  }
});
```

### Summernote

Summernote needs jQuery. This example uses the Bootstrap 5 build of Summernote:

```html
<link href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.js"></script>

<textarea id="summernote-editor" name="content">{{ old('content') }}</textarea>

<script>
  $(function () {
    // Open the file manager and call cb with the chosen items.
    function lfm(options, cb) {
      var route_prefix = (options && options.prefix) ? options.prefix : '/filemanager';
      var type = (options && options.type) || 'file';
      window.open(route_prefix + '?type=' + type, 'FileManager', 'width=1200,height=800');
      window.SetUrl = cb;
    }

    var LFMButton = function (context) {
      return $.summernote.ui.button({
        contents: '<i class="note-icon-picture"></i>',
        tooltip: 'Insert image from the file manager',
        click: function () {
          lfm({ type: 'image' }, function (items) {
            items.forEach(function (item) {
              context.invoke('insertImage', item.url);
            });
          });
        }
      }).render();
    };

    $('#summernote-editor').summernote({
      toolbar: [['insert', ['lfm', 'link']]],
      buttons: { lfm: LFMButton }
    });
  });
</script>
```

## Stand-alone button (jQuery)

Fill an input with the URL of the chosen file, and show a preview of chosen images.

1. Publish the package's public files, if you have not done it yet:

    ```bash
    php artisan vendor:publish --tag=lfm_public
    ```

2. Add a button, an input and a preview holder. `data-input` and `data-preview` are the ids of the input and the holder.

    ```html
    <div class="input-group">
      <button id="lfm" type="button" data-input="thumbnail" data-preview="holder" class="btn btn-primary">
        <i class="fa-regular fa-image"></i> Choose
      </button>
      <input id="thumbnail" class="form-control" type="text" name="filepath">
    </div>
    <div id="holder" style="margin-top:15px;max-height:100px;"></div>
    ```

3. Load the script after jQuery and start it:

    ```html
    <script src="/vendor/laravel-filemanager/js/stand-alone-button.js"></script>
    <script>
      $('#lfm').filemanager('image');   // or 'file'
    </script>
    ```

    If the file manager is not at `/filemanager`, give its address:

    ```js
    $('#lfm').filemanager('image', { prefix: route_prefix });
    ```

Several files can be chosen at once: their URLs are joined with commas. Files without a thumbnail (for example PDFs) get no preview.

## Stand-alone button (plain JavaScript)

The same without jQuery:

```js
function lfm(id, type, options) {
  var button = document.getElementById(id);

  button.addEventListener('click', function () {
    var route_prefix = (options && options.prefix) ? options.prefix : '/filemanager';
    var target_input = document.getElementById(button.getAttribute('data-input'));
    var target_preview = document.getElementById(button.getAttribute('data-preview'));

    window.open(route_prefix + '?type=' + (type || 'file'), 'FileManager', 'width=1200,height=800');

    window.SetUrl = function (items) {
      target_input.value = items.map(function (item) { return item.url; }).join(',');
      target_input.dispatchEvent(new Event('change'));

      target_preview.innerHTML = '';
      items.forEach(function (item) {
        if (!item.thumb_url) {
          return;
        }
        var img = document.createElement('img');
        img.style.height = '5rem';
        img.src = item.thumb_url;
        target_preview.appendChild(img);
      });
      target_preview.dispatchEvent(new Event('change'));
    };
  });
}

lfm('lfm', 'image');
lfm('lfm2', 'file', { prefix: route_prefix });
```

The first argument is the id of the button and the second is the type: `image` or `file`.

## Promise helper

`filemanager.js` (published with `--tag=lfm_public`) opens the file manager and gives back the chosen items as a Promise:

```html
<script src="/vendor/laravel-filemanager/js/filemanager.min.js"></script>
<script>
  filemanager('/filemanager?type=Images').then(function (items) {
    console.log(items.map(function (item) { return item.url; }));
  });
</script>
```

If the user closes the window without choosing, the Promise never resolves.

## Embed the file manager in a page

```html
<iframe src="/filemanager?type=Images" style="width: 100%; height: 500px; border: none;"></iframe>
```

## What the file manager sends back

When a user chooses files, the file manager:

1. calls the editor that opened it (CKEditor, TinyMCE), or
2. calls the function named in the `callback` address parameter, for example `/filemanager?type=Images&callback=myPicker` calls `myPicker(items)` on the window or on the parent page (useful with an iframe), or
3. calls `window.SetUrl(items)` on the window that opened it (the stand-alone buttons above).

Each item has `url`, `name`, `thumb_url` (empty for files without a thumbnail), `is_file`, `is_image` and `time`.

## Address parameters

| Parameter | Example | What it does |
| --- | --- | --- |
| `type` | `Images`, `Files` | The folder category to open. |
| `callback` | `myPicker` | Name of the function to call with the chosen items. |
| `editor`, `field_name`, `CKEditorFuncNum` | | Set by the editors (TinyMCE 5+, TinyMCE 4, CKEditor). |
