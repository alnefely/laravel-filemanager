<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(strtolower(substr(app()->getLocale(), 0, 2)), ['ar', 'he', 'fa', 'ur']) ? 'rtl' : 'ltr' }}">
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
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css" integrity="sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jquery-ui-dist@1.13.3/jquery-ui.min.css" integrity="sha384-Wdf9be1Zb3KyYwg8A+RZyGXu7V52PYvfwVvmBllPV+Zt39d2+PnJpzm8v6ZEbIIW" crossorigin="anonymous">
  <link rel="stylesheet" href="{{ asset('vendor/laravel-filemanager/css/cropper.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/laravel-filemanager/css/dropzone.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/laravel-filemanager/css/mime-icons.min.css') }}">
  <style>{!! \File::get(base_path('vendor/unisharp/laravel-filemanager/public/css/lfm.css')) !!}</style>
  {{-- Use the line below instead of the above if you need to cache the css. --}}
  {{-- <link rel="stylesheet" href="{{ asset('/vendor/laravel-filemanager/css/lfm.css') }}"> --}}
</head>
<body>
  <div class="lfm-app">
    <aside class="lfm-sidebar" id="sidebar" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}">
      <div class="lfm-sidebar-actions">
        <button type="button" class="btn btn-primary lfm-btn-block" id="upload">
          <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
          <span>{{ trans('laravel-filemanager::lfm.nav-upload') }}</span>
        </button>
        <button type="button" class="btn btn-secondary lfm-btn-block" id="add-folder">
          <i class="fas fa-folder-plus" aria-hidden="true"></i>
          <span>{{ trans('laravel-filemanager::lfm.nav-new') }}</span>
        </button>
      </div>
      <nav id="tree" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}"></nav>
    </aside>
    <div class="lfm-backdrop" id="tree-backdrop" aria-hidden="true"></div>

    <header class="lfm-topbar" id="nav">
      <button type="button" class="lfm-icon-btn d-lg-none" id="show_tree" aria-label="{{ trans('laravel-filemanager::lfm.title-panel') }}">
        <i class="fas fa-bars" aria-hidden="true"></i>
      </button>
      <button type="button" class="lfm-icon-btn d-none" id="to-previous" aria-label="{{ trans('laravel-filemanager::lfm.nav-back') }}" title="{{ trans('laravel-filemanager::lfm.nav-back') }}">
        <i class="fas fa-arrow-left lfm-flip-rtl" aria-hidden="true"></i>
      </button>

      <div class="lfm-location">
        <nav aria-label="breadcrumb" class="d-none d-lg-block" id="breadcrumbs">
          <ol class="breadcrumb"></ol>
        </nav>
        <span class="d-lg-none" id="current_folder"></span>
      </div>

      <span class="lfm-spinner" id="loading" role="status" aria-label="Loading"></span>

      <button type="button" class="lfm-icon-btn d-lg-none" data-open-upload aria-label="{{ trans('laravel-filemanager::lfm.nav-upload') }}" title="{{ trans('laravel-filemanager::lfm.nav-upload') }}">
        <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
      </button>

      <div class="lfm-tools" id="nav-buttons">
        <div class="lfm-search" role="search">
          <i class="fas fa-search" aria-hidden="true"></i>
          <input type="search" name="keyword" id="keyword" autocomplete="off" aria-label="{{ trans('laravel-filemanager::lfm.placeholder-keyword') }}" placeholder="{{ trans('laravel-filemanager::lfm.placeholder-keyword') }}">
          <button type="button" class="lfm-search-clear" id="keyword-reset-button" aria-label="{{ trans('laravel-filemanager::lfm.btn-reset') }}" title="{{ trans('laravel-filemanager::lfm.btn-reset') }}">
            <i class="fas fa-times" aria-hidden="true"></i>
          </button>
        </div>

        <div class="lfm-segmented" role="group" aria-label="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }} / {{ trans('laravel-filemanager::lfm.nav-list') }}">
          <button type="button" data-display="grid" aria-pressed="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }}" title="{{ trans('laravel-filemanager::lfm.nav-thumbnails') }}">
            <i class="fas fa-th-large" aria-hidden="true"></i>
          </button>
          <button type="button" data-display="list" aria-pressed="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-list') }}" title="{{ trans('laravel-filemanager::lfm.nav-list') }}">
            <i class="fas fa-list-ul" aria-hidden="true"></i>
          </button>
        </div>

        <div class="dropdown">
          <button type="button" class="lfm-icon-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="{{ trans('laravel-filemanager::lfm.nav-sort') }}" title="{{ trans('laravel-filemanager::lfm.nav-sort') }}">
            <i class="fas fa-sort-amount-down" aria-hidden="true"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-right"></div>
        </div>
      </div>
    </header>

    <main class="lfm-main" id="main">
      <div id="alerts"></div>

      <div class="lfm-content-head">
        <label class="lfm-switch multiple-selection-toggle-label">
          <input type="checkbox" id="multiple-selection-toggle">
          <span class="lfm-switch-track" aria-hidden="true"></span>
          <span>{{ trans('laravel-filemanager::lfm.menu-multiple') }}</span>
        </label>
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
          <time class="text-truncate"></time>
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
          <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('laravel-filemanager::lfm.btn-close') }}"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
          <form action="{{ route('unisharp.lfm.upload') }}" role='form' id='uploadForm' name='uploadForm' method='post' enctype='multipart/form-data' class="dropzone">
            <div class="form-group" id="attachment">
              <button type="button" class="btn btn-primary w-100" id="upload-button">
                <i class="fas fa-folder-open" aria-hidden="true"></i>
                <span>{{ trans('laravel-filemanager::lfm.message-choose') }}</span>
              </button>
            </div>
            <input type='hidden' name='working_dir' id='working_dir'>
            <input type='hidden' name='type' id='type' value='{{ request("type") }}'>
            <input type='hidden' name='_token' value='{{csrf_token()}}'>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="notify" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="confirm" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
          <button type="button" class="btn btn-primary" data-dismiss="modal" id="confirm-button-yes">{{ trans('laravel-filemanager::lfm.btn-confirm') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="dialog" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title"></h2>
        </div>
        <div class="modal-body">
          <input type="text" class="form-control" autocomplete="off">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-close') }}</button>
          <button type="button" class="btn btn-primary" data-dismiss="modal">{{ trans('laravel-filemanager::lfm.btn-confirm') }}</button>
        </div>
      </div>
    </div>
  </div>

  <div id="carouselTemplate" class="d-none carousel slide" data-ride="carousel">
    <ol class="carousel-indicators">
      <li data-target="#previewCarousel" data-slide-to="0" class="active"></li>
    </ol>
    <div class="carousel-inner">
      <div class="carousel-item active">
        <a class="carousel-label"></a>
        <div class="carousel-image"></div>
      </div>
    </div>
    <a class="carousel-control-prev" href="#previewCarousel" role="button" data-slide="prev">
      <div class="carousel-control-background" aria-hidden="true">
        <i class="fas fa-chevron-left"></i>
      </div>
      <span class="sr-only">Previous</span>
    </a>
    <a class="carousel-control-next" href="#previewCarousel" role="button" data-slide="next">
      <div class="carousel-control-background" aria-hidden="true">
        <i class="fas fa-chevron-right"></i>
      </div>
      <span class="sr-only">Next</span>
    </a>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js" integrity="sha384-9/reFTGAW83EW2RDu2S0VKaIzap3H66lZH81PoYlFhbGU+6BZp6G7niu735Sk7lN" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js" integrity="sha384-+sLIOodYLS7CIrQpBjl+C7nPvqq+FbNUBDunl/OZv93DB7Ln/533i8e/mZXLi/P+" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/jquery-ui-dist@1.13.3/jquery-ui.min.js" integrity="sha384-oVpH0DXO9nadZxTmPSQo3YwWqfN/Up9aRDHCxLrw8A2LjkFNcM/XILw4KGMaL95z" crossorigin="anonymous"></script>
  <script src="{{ asset('vendor/laravel-filemanager/js/cropper.min.js') }}"></script>
  <script src="{{ asset('vendor/laravel-filemanager/js/dropzone.min.js') }}"></script>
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
      }
    ];
  </script>
  <script>{!! \File::get(base_path('vendor/unisharp/laravel-filemanager/public/js/script.js')) !!}</script>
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
        this.on('success', function(file, response) {
          if (response == 'OK') {
            loadFolders();
          } else {
            this.defaultOptions.error(file, response.join('\n'));
          }
        });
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
