@php
  $lfm_max = (int) config('lfm.max_image_dimension', 10000);
@endphp
<div class="lfm-edit" id="lfm-resize"
     data-width="{{ (int) $original_width }}"
     data-height="{{ (int) $original_height }}"
     data-max="{{ $lfm_max }}">
  <div class="lfm-edit-stage lfm-resize-stage">
    <div class="lfm-resize-frame">
      <img src="{{ $img->url . (strpos($img->url, '?') === false ? '?' : '&') . 'v=' . $img->time }}" alt="{{ $img->name }}" draggable="false">
      <span class="lfm-resize-handle" role="presentation"></span>
    </div>
  </div>

  <aside class="lfm-edit-panel">
    <div class="lfm-edit-heading">
      <h2 class="lfm-edit-title">{{ trans('laravel-filemanager::lfm.menu-resize') }}</h2>
      <p class="lfm-edit-file" title="{{ $img->name }}">{{ $img->name }}</p>
    </div>

    <div class="lfm-edit-section">
      <p class="lfm-edit-meta">
        {{ trans('laravel-filemanager::lfm.resize-original') }}:
        <span dir="ltr">{{ (int) $original_width }} × {{ (int) $original_height }} px</span>
      </p>

      <div class="lfm-dims">
        <label class="lfm-dim">
          <span class="lfm-edit-label">{{ rtrim(trans('laravel-filemanager::lfm.resize-new-width'), ': ') }}</span>
          <span class="lfm-dim-input">
            <input type="number" id="width_display" class="form-control" min="1" max="{{ $lfm_max }}" step="1" inputmode="numeric" value="{{ (int) $original_width }}" dir="ltr">
            <span aria-hidden="true">px</span>
          </span>
        </label>

        <button type="button" class="lfm-lock" id="lfm-resize-lock" aria-pressed="true"
                aria-label="{{ trans('laravel-filemanager::lfm.resize-lock') }}" title="{{ trans('laravel-filemanager::lfm.resize-lock') }}">
          <i class="fas fa-link" aria-hidden="true"></i>
        </button>

        <label class="lfm-dim">
          <span class="lfm-edit-label">{{ rtrim(trans('laravel-filemanager::lfm.resize-new-height'), ': ') }}</span>
          <span class="lfm-dim-input">
            <input type="number" id="height_display" class="form-control" min="1" max="{{ $lfm_max }}" step="1" inputmode="numeric" value="{{ (int) $original_height }}" dir="ltr">
            <span aria-hidden="true">px</span>
          </span>
        </label>
      </div>
    </div>

    <div class="lfm-edit-section">
      <span class="lfm-edit-label" id="lfm-resize-scale-label">{{ trans('laravel-filemanager::lfm.resize-scale') }}</span>
      <div class="lfm-chips" role="group" aria-labelledby="lfm-resize-scale-label">
        <button type="button" class="lfm-chip" data-scale="0.25" dir="ltr">25%</button>
        <button type="button" class="lfm-chip" data-scale="0.5" dir="ltr">50%</button>
        <button type="button" class="lfm-chip" data-scale="0.75" dir="ltr">75%</button>
        <button type="button" class="lfm-chip" data-scale="1" dir="ltr">100%</button>
      </div>
    </div>

    <div class="lfm-edit-actions">
      <button type="button" class="btn btn-primary" data-resize="replace">
        <i class="fas fa-up-right-and-down-left-from-center" aria-hidden="true"></i>
        <span>{{ trans('laravel-filemanager::lfm.btn-resize') }}</span>
      </button>
      <button type="button" class="btn btn-secondary" data-resize="copy">
        <i class="far fa-copy" aria-hidden="true"></i>
        <span>{{ trans('laravel-filemanager::lfm.btn-resize-copy') }}</span>
      </button>
      <button type="button" class="btn btn-link lfm-edit-cancel" data-resize="cancel">{{ trans('laravel-filemanager::lfm.btn-cancel') }}</button>
    </div>

    <input type="hidden" id="img" name="img" value="{{ $img->name }}">
    <input type="hidden" id="width" name="width" value="{{ (int) $original_width }}">
    <input type="hidden" id="height" name="height" value="{{ (int) $original_height }}">
  </aside>
</div>

<script>
  (function () {
    var root = document.getElementById('lfm-resize');
    var stage = root.querySelector('.lfm-resize-stage');
    var frame = root.querySelector('.lfm-resize-frame');
    var handle = root.querySelector('.lfm-resize-handle');
    var widthInput = document.getElementById('width_display');
    var heightInput = document.getElementById('height_display');
    var lockButton = document.getElementById('lfm-resize-lock');

    var original = { width: +root.dataset.width, height: +root.dataset.height };
    var max = +root.dataset.max || 10000;
    var ratio = original.width / original.height;
    var size = { width: original.width, height: original.height };
    var locked = true;

    function clamp(value) {
      return Math.min(max, Math.max(1, Math.round(value) || 1));
    }

    // Pixels on screen per image pixel, so the frame shows the new size
    // relative to the original. Images never scale above 100%.
    function displayScale() {
      var style = getComputedStyle(stage);
      var w = stage.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
      var h = stage.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
      var biggest = { width: Math.max(original.width, size.width), height: Math.max(original.height, size.height) };
      return Math.min(1, w / biggest.width, h / biggest.height);
    }

    function render() {
      var scale = displayScale();
      frame.style.width = (size.width * scale) + 'px';
      frame.style.height = (size.height * scale) + 'px';
      widthInput.value = size.width;
      heightInput.value = size.height;
      $('#width').val(size.width);
      $('#height').val(size.height);
      $(root).find('[data-scale]').each(function () {
        var s = parseFloat(this.dataset.scale);
        var pressed = size.width === clamp(original.width * s) && size.height === clamp(original.height * s);
        this.setAttribute('aria-pressed', pressed ? 'true' : 'false');
      });
    }

    function setWidth(value) {
      size.width = clamp(value);
      if (locked) size.height = clamp(size.width / ratio);
      render();
    }

    function setHeight(value) {
      size.height = clamp(value);
      if (locked) size.width = clamp(size.height * ratio);
      render();
    }

    widthInput.addEventListener('input', function () { if (this.value) setWidth(+this.value); });
    heightInput.addEventListener('input', function () { if (this.value) setHeight(+this.value); });
    widthInput.addEventListener('blur', render);
    heightInput.addEventListener('blur', render);

    lockButton.addEventListener('click', function () {
      locked = !locked;
      this.setAttribute('aria-pressed', locked ? 'true' : 'false');
      this.querySelector('i').className = 'fas ' + (locked ? 'fa-link' : 'fa-link-slash');
      if (locked) {
        ratio = size.width / size.height;
      }
    });

    $(root).on('click', '[data-scale]', function () {
      var s = parseFloat(this.dataset.scale);
      ratio = original.width / original.height;
      size = { width: clamp(original.width * s), height: clamp(original.height * s) };
      render();
    });

    // Drag the corner handle to resize. Pointer events cover mouse, pen and touch.
    handle.addEventListener('pointerdown', function (event) {
      event.preventDefault();
      handle.setPointerCapture(event.pointerId);
      var rtl = getComputedStyle(root).direction === 'rtl';
      var start = { x: event.clientX, y: event.clientY, width: size.width, height: size.height, scale: displayScale() };
      root.classList.add('is-dragging');

      function move(e) {
        var dx = (e.clientX - start.x) * (rtl ? -1 : 1) / start.scale;
        var dy = (e.clientY - start.y) / start.scale;
        if (locked) {
          // Follow whichever direction moved the most.
          if (Math.abs(dx) >= Math.abs(dy) * ratio) setWidth(start.width + dx);
          else setHeight(start.height + dy);
        } else {
          size.width = clamp(start.width + dx);
          size.height = clamp(start.height + dy);
          render();
        }
      }

      function end() {
        root.classList.remove('is-dragging');
        handle.removeEventListener('pointermove', move);
        handle.removeEventListener('pointerup', end);
        handle.removeEventListener('pointercancel', end);
      }

      handle.addEventListener('pointermove', move);
      handle.addEventListener('pointerup', end);
      handle.addEventListener('pointercancel', end);
    });

    var observer = null;
    if (window.ResizeObserver) {
      observer = new ResizeObserver(render);
      observer.observe(stage);
    } else {
      $(window).on('resize.lfmResize', render);
    }
    window.lfmEditorCleanup = function () {
      if (observer) observer.disconnect();
      $(window).off('resize.lfmResize');
    };
    render();

    function send(route) {
      $(root).find('[data-resize]').prop('disabled', true);
      return performLfmPost(route, {
        img: $('#img').val(),
        dataWidth: size.width,
        dataHeight: size.height
      }).done(function () { loadItems(); }).always(function () {
        $(root).find('[data-resize]').prop('disabled', false);
      });
    }

    // Kept as globals for custom views that call them.
    window.doResize = function () { return send('doresize'); };
    window.doResizeNew = function () { return send('doresizenew'); };

    $(root).on('click', '[data-resize]', function () {
      var action = $(this).data('resize');
      if (action === 'replace') doResize();
      if (action === 'copy') doResizeNew();
      if (action === 'cancel') loadItems();
    });
  })();
</script>
