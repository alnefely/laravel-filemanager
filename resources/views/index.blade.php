@php
  $lfm_rtl = in_array(strtolower(substr(app()->getLocale(), 0, 2)), ['ar', 'he', 'fa', 'ur']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $lfm_rtl ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=EDGE" />
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <!-- Chrome, Firefox OS and Opera -->
  <meta name="theme-color" content="#333844">
  <!-- Windows Phone -->
  <meta name="msapplication-navbutton-color" content="#333844">
  <!-- iOS Safari -->
  <meta name="apple-mobile-web-app-status-bar-style" content="#333844">

  <title>{{ trans('laravel-filemanager::lfm.title-page') }}</title>
  <link rel="shortcut icon" type="image/png" href="{{ asset('vendor/laravel-filemanager/img/72px color.png') }}">
  @if ($lfm_rtl)
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.rtl.min.css" integrity="sha384-CfCrinSRH2IR6a4e6fy2q6ioOX7O6Mtm1L9vRvFZ1trBncWmMePhzvafv7oIcWiW" crossorigin="anonymous">
  @else
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  @endif
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css" integrity="sha384-nRgPTkuX86pH8yjPJUAFuASXQSSl2/bBUiNV47vSYpKFxHJhbcrGnmlYpYJMeD7a" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" integrity="sha384-6LFfkTKLRlzFtgx8xsWyBdKGpcMMQTkv+dB7rAbugeJAu1Ym2q1Aji1cjHBG12Xh" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/dropzone@5.9.3/dist/min/dropzone.min.css" integrity="sha384-hKRH7ZmTc4+t+iae668SDRfEsjc7HT3VrEMKuSwiDUK4pNQXd/v9BPVpIa0OLlp7" crossorigin="anonymous">
  <link rel="stylesheet" href="{{ asset('vendor/laravel-filemanager/css/mime-icons.min.css') }}">
  <style>{!! \UniSharp\LaravelFilemanager\Lfm::inlineAsset('css/lfm.css') !!}</style>
  {{-- Use the line below instead of the above if you need to cache the css. --}}
  {{-- <link rel="stylesheet" href="{{ asset('/vendor/laravel-filemanager/css/lfm.css') }}"> --}}
</head>
<body>
  <div class="lfm-app">
    <aside class="lfm-sidebar" id="sidebar" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}">
      <div class="lfm-sidebar-head">
        <span class="lfm-sidebar-title">{{ trans('laravel-filemanager::lfm.title-page') }}</span>
        <button type="button" class="lfm-icon-btn lfm-drawer-only" id="close_tree" aria-label="{{ trans('laravel-filemanager::lfm.btn-close') }}" title="{{ trans('laravel-filemanager::lfm.btn-close') }}">
          <i class="fas fa-times" aria-hidden="true"></i>
        </button>
      </div>
      <nav id="tree" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}"></nav>
    </aside>
    <div class="lfm-backdrop" id="tree-backdrop" aria-hidden="true"></div>

    <header class="lfm-topbar" id="nav">
      <button type="button" class="lfm-icon-btn lfm-drawer-only" id="show_tree" aria-controls="sidebar" aria-expanded="false" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}">
        <i class="fas fa-bars" aria-hidden="true"></i>
      </button>
      <button type="button" class="lfm-icon-btn d-none" id="to-previous" aria-label="{{ trans('laravel-filemanager::lfm.nav-back') }}" title="{{ trans('laravel-filemanager::lfm.nav-back') }}">
        <i class="fas fa-arrow-left lfm-flip-rtl" aria-hidden="true"></i>
      </button>

      <div class="lfm-location">
        <nav aria-label="breadcrumb" id="breadcrumbs">
          <ol class="breadcrumb"></ol>
        </nav>
        <span id="current_folder"></span>
      </div>

      <span class="lfm-spinner" id="loading" role="status" aria-label="Loading"></span>

      <div class="lfm-search" role="search">
        <i class="fas fa-search" aria-hidden="true"></i>
        <input type="search" name="keyword" id="keyword" autocomplete="off" aria-label="{{ trans('laravel-filemanager::lfm.placeholder-keyword') }}" placeholder="{{ trans('laravel-filemanager::lfm.placeholder-keyword') }}">
        <button type="button" class="lfm-search-clear" id="keyword-reset-button" aria-label="{{ trans('laravel-filemanager::lfm.btn-reset') }}" title="{{ trans('laravel-filemanager::lfm.btn-reset') }}">
          <i class="fas fa-times" aria-hidden="true"></i>
        </button>
      </div>
    </header>

    <main class="lfm-main" id="main">
      <div id="alerts"></div>

      <div class="lfm-toolbar">
        <div class="lfm-toolbar-main">
          <button type="button" class="btn btn-primary" id="upload">
            <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
            <span>{{ trans('laravel-filemanager::lfm.nav-upload') }}</span>
          </button>
          <button type="button" class="btn btn-secondary" id="add-folder">
            <i class="fas fa-folder-plus" aria-hidden="true"></i>
            <span>{{ trans('laravel-filemanager::lfm.nav-new') }}</span>
          </button>
        </div>

        <div class="lfm-tools" id="nav-buttons">
          <label class="lfm-switch multiple-selection-toggle-label">
            <input type="checkbox" id="multiple-selection-toggle">
            <span class="lfm-switch-track" aria-hidden="true"></span>
            <span>{{ trans('laravel-filemanager::lfm.menu-multiple') }}</span>
          </label>

          <div class="lfm-segmented" role="group" aria-label="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }} / {{ trans('laravel-filemanager::lfm.nav-list') }}">
            <button type="button" data-display="grid" aria-pressed="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }}" title="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }}">
              <i class="fas fa-th-large" aria-hidden="true"></i>
            </button>
            <button type="button" data-display="list" aria-pressed="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-list') }}" title="{{ trans('laravel-filemanager::lfm.nav-list') }}">
              <i class="fas fa-list-ul" aria-hidden="true"></i>
            </button>
          </div>

          <div class="dropdown">
            <button type="button" class="lfm-sort-btn" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-sort') }}" title="{{ trans('laravel-filemanager::lfm.nav-sort') }}">
              <i class="fas fa-sort-amount-down" aria-hidden="true"></i>
              <span class="lfm-sort-label"></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end"></div>
          </div>

          <button type="button" class="lfm-sort-btn lfm-refresh-btn" id="refresh" aria-label="{{ trans('laravel-filemanager::lfm.nav-refresh') }}" title="{{ trans('laravel-filemanager::lfm.nav-refresh') }}">
            <i class="fas fa-rotate-right" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <div id="empty" class="d-none">
        <i class="far fa-folder-open" aria-hidden="true"></i>
        <p>{{ trans('laravel-filemanager::lfm.message-empty') }}</p>
        <button type="button" class="btn btn-secondary" data-open-upload>
          <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
          <span>{{ trans('laravel-filemanager::lfm.nav-upload') }}</span>
        </button>
      </div>

      <div id="content"></div>
      <div id="pagination"></div>

      <a id="item-template" class="d-none">
        <div class="square"></div>

        <div class="info">
          <div class="item_name text-truncate"></div>
          <div class="item_meta">
            <span class="item_size" dir="ltr"></span>
            <time class="text-truncate"></time>
          </div>
        </div>
      </a>
    </main>
  </div>

  <div class="lfm-tray d-none" id="actions" role="toolbar" aria-label="{{ trans('laravel-filemanager::lfm.menu-multiple') }}">
    <div class="lfm-tray-info">
      <button type="button" class="lfm-icon-btn" id="cancel_selection" aria-label="{{ trans('laravel-filemanager::lfm.menu-cancel-selection') }}" title="{{ trans('laravel-filemanager::lfm.menu-cancel-selection') }}">
        <i class="fas fa-times" aria-hidden="true"></i>
      </button>
      <span id="selection-count" aria-live="polite"></span>
    </div>
    <div class="lfm-tray-actions" id="selection-actions">
      <button type="button" class="lfm-tray-btn" data-action="openfolder" data-multiple="false">
        <i class="fas fa-folder-open" aria-hidden="true"></i><span>{{ trans('laravel-filemanager::lfm.btn-open') }}</span>
      </button>
      <button type="button" class="lfm-tray-btn" data-action="preview" data-multiple="true">
        <i class="fas fa-images" aria-hidden="true"></i><span>{{ trans('laravel-filemanager::lfm.menu-view') }}</span>
      </button>
    </div>
    <button type="button" class="btn lfm-btn-marker" data-action="use" data-multiple="true">
      <i class="fas fa-check" aria-hidden="true"></i><span>{{ trans('laravel-filemanager::lfm.btn-confirm') }}</span>
    </button>
  </div>

  <div class="modal fade" id="uploadModal" tabindex="-1" role="dialog" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="uploadModalLabel">{{ trans('laravel-filemanager::lfm.title-upload') }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ trans('laravel-filemanager::lfm.btn-close') }}"></button>
        </div>
        <div class="modal-body">
          <form action="{{ route('unisharp.lfm.upload') }}" role='form' id='uploadForm' name='uploadForm' method='post' enctype='multipart/form-data' class="dropzone">
            <div class="mb-3" id="attachment">
              <button type="button" class="btn btn-primary w-100" id="upload-button">
                <i class="fas fa-folder-open" aria-hidden="true"></i>
                <span>{{ trans('laravel-filemanager::lfm.message-choose') }}</span>
              </button>
            </div>
            <input type='hidden' name='working_dir' id='working_dir'>
            <input type='hidden' name='type' id='type' value='{{ is_string(request("type")) ? request("type") : "" }}'>
            <input type='hidden' name='_token' value='{{csrf_token()}}'>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="notify" tabindex="-1" role="dialog" aria-label="{{ trans('laravel-filemanager::lfm.title-page') }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="confirm" tabindex="-1" role="dialog" aria-label="{{ trans('laravel-filemanager::lfm.btn-confirm') }}" aria-describedby="confirmBody" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body" id="confirmBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
          <button type="button" class="btn btn-primary" data-bs-dismiss="modal" id="confirm-button-yes">{{ trans('laravel-filemanager::lfm.btn-confirm') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="dialog" tabindex="-1" role="dialog" aria-labelledby="dialogTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="dialogTitle"></h2>
        </div>
        <div class="modal-body">
          <input type="text" class="form-control" autocomplete="off" aria-labelledby="dialogTitle">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
          <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-confirm') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div id="carouselTemplate" class="d-none carousel slide" data-bs-ride="false">
    <div class="carousel-indicators">
      <button type="button" data-bs-target="#previewCarousel" data-bs-slide-to="0" class="active" aria-label="1"></button>
    </div>
    <div class="carousel-inner">
      <div class="carousel-item active">
        <a class="carousel-label"></a>
        <div class="carousel-image"></div>
      </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#previewCarousel" data-bs-slide="prev">
      <div class="carousel-control-background" aria-hidden="true">
        <i class="fas fa-chevron-left lfm-flip-rtl"></i>
      </div>
      <span class="visually-hidden">{{ trans('laravel-filemanager::lfm.btn-previous') }}</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#previewCarousel" data-bs-slide="next">
      <div class="carousel-control-background" aria-hidden="true">
        <i class="fas fa-chevron-right lfm-flip-rtl"></i>
      </div>
      <span class="visually-hidden">{{ trans('laravel-filemanager::lfm.btn-next') }}</span>
    </button>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js" integrity="sha384-jrOgQzBlDeUNdmQn3rUt/PZD+pdcRBdWd/HWRqRo+n2OR2QtGyjSaJC0GiCeH+ir" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/dropzone@5.9.3/dist/min/dropzone.min.js" integrity="sha384-PwiT+fWTPpIySx6DrH1FKraKo+LvVpOClsjx0TSdMYTKi7BR1hR149f4VHLUUnfA" crossorigin="anonymous"></script>
  <script>
    var lang = {!! json_encode(trans('laravel-filemanager::lfm'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    var actions = [
      // {
      //   name: 'use',
      //   icon: 'check',
      //   label: 'Confirm',
      //   multiple: true
      // },
      {
        name: 'rename',
        icon: 'pen',
        label: lang['menu-rename'],
        multiple: false
      },
      {
        name: 'download',
        icon: 'download',
        label: lang['menu-download'],
        multiple: true
      },
      // {
      //   name: 'preview',
      //   icon: 'image',
      //   label: lang['menu-view'],
      //   multiple: true
      // },
      {
        name: 'move',
        icon: 'file-export',
        label: lang['menu-move'],
        multiple: true
      },
      {
        name: 'resize',
        icon: 'expand-arrows-alt',
        label: lang['menu-resize'],
        multiple: false
      },
      {
        name: 'crop',
        icon: 'crop',
        label: lang['menu-crop'],
        multiple: false
      },
      {
        name: 'trash',
        icon: 'trash-alt',
        label: lang['menu-delete'],
        multiple: true
      },
    ];

    var sortings = [
      {
        by: 'alphabetic',
        icon: 'sort-alpha-down',
        label: lang['nav-sort-alphabetic']
      },
      {
        by: 'time',
        icon: 'clock',
        label: lang['nav-sort-time']
      },
      {
        by: 'size',
        icon: 'weight-hanging',
        label: lang['nav-sort-size']
      }
    ];
  </script>
  <script>{!! \UniSharp\LaravelFilemanager\Lfm::inlineAsset('js/script.js') !!}</script>
  {{-- Use the line below instead of the above if you need to cache the script. --}}
  {{-- <script src="{{ asset('vendor/laravel-filemanager/js/script.js') }}"></script> --}}
  <script>
    Dropzone.options.uploadForm = {
      paramName: "upload[]", // The name that will be used to transfer the file
      uploadMultiple: false,
      parallelUploads: 5,
      timeout:0,
      clickable: '#upload-button',
      dictDefaultMessage: lang['message-drop'],
      init: function() {
        var _this = this; // For the closure
        var uploaded = false;
        this.on('success', function(file, response) {
          if (response == 'OK') {
            uploaded = true;
            return;
          }

          // The server answers 200 with a list of messages when it refuses a file.
          var message = Array.isArray(response) ? response.join('\n')
            : (response && response.error && response.error.message) || String(response);
          file.status = Dropzone.ERROR;
          if (file.previewElement) {
            file.previewElement.classList.remove('dz-success');
          }
          this.emit('error', file, message);
        });
        // Refresh the folders and files once, after the whole batch.
        this.on('queuecomplete', function () {
          if (uploaded) {
            uploaded = false;
            loadFolders();
          }
        });
        // Start empty the next time the dialog opens.
        $('#uploadModal').on('hidden.bs.modal', function () {
          if (!_this.getUploadingFiles().length && !_this.getQueuedFiles().length) {
            _this.removeAllFiles();
          }
        });
      },
      // Same as Dropzone's own handler, but skips files that fail to decode:
      // Dropzone 5.9 then passes an Event instead of a data URL.
      thumbnail: function (file, dataUrl) {
        if (!file.previewElement || typeof dataUrl !== 'string') {
          return;
        }
        file.previewElement.classList.remove('dz-file-preview');
        file.previewElement.querySelectorAll('[data-dz-thumbnail]').forEach(function (img) {
          img.alt = file.name;
          img.src = dataUrl;
        });
        setTimeout(function () { file.previewElement.classList.add('dz-image-preview'); }, 1);
      },
      acceptedFiles: "{{ implode(',', $helper->availableMimeTypes()) }}",
      maxFilesize: ({{ $helper->maxUploadSize() }} / 1000)
    }

    var token = getUrlParam('token');
    if (token !== null) {
      Dropzone.options.uploadForm.headers = {
        'Authorization': 'Bearer ' + token
      };
    }
  </script>
</body>
</html>
