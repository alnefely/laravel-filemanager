<h2 class="lfm-dialog-title">{{ trans('laravel-filemanager::lfm.menu-move') }}</h2>

<ul class="nav nav-pills flex-column" id="move-folders">
  @foreach($root_folders as $root_folder)
    <li class="nav-item">
      <a class="nav-link" href="#" data-type="0" data-path="{{ $root_folder->url }}">
        <i class="fa fa-folder fa-fw"></i> {{ $root_folder->name }}
      </a>
    </li>
    @foreach($root_folder->children as $directory)
    <li class="nav-item sub-item">
      <a class="nav-link" href="#" data-type="0" data-path="{{ $directory->url }}">
        <i class="fa fa-folder fa-fw"></i> {{ $directory->name }}
      </a>
    </li>
    @endforeach
  @endforeach
</ul>

<script>
  (function () {
    // Folder paths are read from data attributes (escaped by Blade),
    // never placed inside JavaScript code.
    var items = {!! json_encode(array_values((array) $items), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

    $('#move-folders').on('click', 'a[data-path]', function (e) {
      e.preventDefault();
      hideModal('#notify');
      performLfmPost('domove', {
        items: items,
        goToFolder: $(this).attr('data-path')
      }).done(refreshFoldersAndItems).fail(function () {
        // Some items may have moved before an error: show the real state.
        loadFolders();
      });
    });
  })();
</script>
