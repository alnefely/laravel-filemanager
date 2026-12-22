<div class="lfm-edit" id="lfm-crop">
  <div class="lfm-edit-stage lfm-crop-stage">
    <div class="lfm-crop-box">
      <img src="{{ $img->url . (strpos($img->url, '?') === false ? '?' : '&') . 'v=' . $img->time }}" alt="{{ $img->name }}" id="lfm-crop-image">
    </div>
  </div>

  <aside class="lfm-edit-panel">
    <div class="lfm-edit-heading">
      <h2 class="lfm-edit-title">{{ trans('laravel-filemanager::lfm.menu-crop') }}</h2>
      <p class="lfm-edit-file" title="{{ $img->name }}">{{ $img->name }}</p>
    </div>

    <div class="lfm-edit-section">
      <div class="lfm-crop-preview-wrap">
        <span class="lfm-edit-label">{{ trans('laravel-filemanager::lfm.editor-preview') }}</span>
        <div class="lfm-crop-preview" aria-hidden="true"></div>
      </div>
      <p class="lfm-edit-meta">
        {{ trans('laravel-filemanager::lfm.crop-selection') }}:
        <output id="lfm-crop-size" dir="ltr">–</output>
      </p>
    </div>

    <div class="lfm-edit-section">
      <span class="lfm-edit-label" id="lfm-crop-ratio-label">{{ trans('laravel-filemanager::lfm.crop-ratio') }}</span>
      <div class="lfm-chips" role="group" aria-labelledby="lfm-crop-ratio-label">
        <button type="button" class="lfm-chip" data-ratio="free" aria-pressed="true">{{ trans('laravel-filemanager::lfm.btn-crop-free') }}</button>
        <button type="button" class="lfm-chip" data-ratio="1" aria-pressed="false" dir="ltr">1:1</button>
        <button type="button" class="lfm-chip" data-ratio="1.3333" aria-pressed="false" dir="ltr">4:3</button>
        <button type="button" class="lfm-chip" data-ratio="1.7778" aria-pressed="false" dir="ltr">16:9</button>
        <button type="button" class="lfm-chip" data-ratio="0.6667" aria-pressed="false" dir="ltr">2:3</button>
      </div>
    </div>

    <div class="lfm-edit-actions">
      <button type="button" class="btn btn-primary" data-crop="replace">
        <i class="fas fa-crop-simple" aria-hidden="true"></i>
        <span>{{ trans('laravel-filemanager::lfm.btn-crop') }}</span>
      </button>
      <button type="button" class="btn btn-secondary" data-crop="copy">
        <i class="far fa-copy" aria-hidden="true"></i>
        <span>{{ trans('laravel-filemanager::lfm.btn-copy-crop') }}</span>
      </button>
      <button type="button" class="btn btn-link lfm-edit-cancel" data-crop="cancel">{{ trans('laravel-filemanager::lfm.btn-cancel') }}</button>
    </div>

    <input type="hidden" id="img" name="img" value="{{ $img->name }}">
    <input type="hidden" id="dataX" name="dataX">
    <input type="hidden" id="dataY" name="dataY">
    <input type="hidden" id="dataWidth" name="dataWidth">
    <input type="hidden" id="dataHeight" name="dataHeight">
  </aside>
</div>

<script>
  (function () {
    var root = document.getElementById('lfm-crop');
    var image = document.getElementById('lfm-crop-image');
    var size = document.getElementById('lfm-crop-size');
    var fields = {
      x: document.getElementById('dataX'),
      y: document.getElementById('dataY'),
      width: document.getElementById('dataWidth'),
      height: document.getElementById('dataHeight')
    };

    // Pictures on another domain (S3, a CDN) can be shown but not read by the
    // page. The server does the cropping, so reading them isn't needed.
    var same_origin = new URL(image.src, location.href).origin === location.origin;

    var cropper = new Cropper(image, {
      checkCrossOrigin: same_origin,
      checkOrientation: same_origin,
      viewMode: 1,
      autoCropArea: 0.85,
      responsive: true,
      background: false,
      preview: root.querySelector('.lfm-crop-preview'),
      crop: function (event) {
        // Coordinates are in the image's own pixels, whatever the zoom level.
        var d = event.detail;
        fields.x.value = Math.round(d.x);
        fields.y.value = Math.round(d.y);
        fields.width.value = Math.round(d.width);
        fields.height.value = Math.round(d.height);
        size.textContent = fields.width.value + ' × ' + fields.height.value + ' px';
      }
    });

    window.lfmEditorCleanup = function () { cropper.destroy(); };

    $(root).on('click', '[data-ratio]', function () {
      var ratio = $(this).data('ratio');
      $(root).find('[data-ratio]').attr('aria-pressed', 'false');
      $(this).attr('aria-pressed', 'true');
      cropper.setAspectRatio(ratio === 'free' ? NaN : parseFloat(ratio));
    });

    function send(route) {
      $(root).find('[data-crop]').prop('disabled', true);
      return performLfmPost(route, {
        img: $('#img').val(),
        dataX: fields.x.value,
        dataY: fields.y.value,
        dataWidth: fields.width.value,
        dataHeight: fields.height.value
      }).done(function () { loadItems(); }).always(function () {
        $(root).find('[data-crop]').prop('disabled', false);
      });
    }

    // Kept as globals for custom views that call them.
    window.performCrop = function () { return send('cropimage'); };
    window.performCropNew = function () { return send('cropnewimage'); };

    $(root).on('click', '[data-crop]', function () {
      var action = $(this).data('crop');
      if (action === 'replace') performCrop();
      if (action === 'copy') performCropNew();
      if (action === 'cancel') loadItems();
    });
  })();
</script>
