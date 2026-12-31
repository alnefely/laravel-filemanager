// A trailing slash ("/laravel-filemanager/") would break every request path.
var lfm_route = location.origin + location.pathname.replace(/\/+$/, '');
var show_list;
var sort_type = 'alphabetic';
var sort_dir = 'asc';
// The direction people expect first: A to Z, newest first, largest first.
var natural_sort_dir = { alphabetic: 'asc', time: 'desc', size: 'desc' };
var multi_selection_enabled = false;
var selected = [];
var items = [];
var is_deleting = false
var items_request = null;
var search_timer = null;
var current_page = 1;
var loaded_dir = null;

// Escape text before it is inserted as HTML (server messages can contain file names).
function escapeHtml(text) {
  return $('<div>').text(text == null ? '' : String(text)).html();
}

// Value for a CSS url(), with quotes and backslashes escaped.
function cssUrl(url) {
  return 'url("' + String(url).replace(/["\\\n]/g, '\\$&') + '")';
}

// Add the file's change time to an address used for display, so a picture that
// was just cropped or resized isn't shown from the browser cache.
function versionedUrl(url, time) {
  // A signed address (S3) stops working when anything is added to it, and it
  // is new on every request anyway.
  if (!url || !time || String(url).indexOf('?') !== -1) return url;
  return url + '?v=' + encodeURIComponent(time);
}

// Thumbnails are loaded only when they are about to scroll into view.
var thumb_observer = ('IntersectionObserver' in window)
  ? new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        showThumb(entry.target);
        thumb_observer.unobserve(entry.target);
      }
    });
  }, { rootMargin: '200px' })
  : null;

function showThumb(element) {
  element.style.backgroundImage = cssUrl(element.getAttribute('data-thumb'));
}

// One look for the outcome of an action: what worked, then what didn't.
function resultHtml(errors, success) {
  var line = function (type, icon, text) {
    return $('<li>').addClass('lfm-result-' + type)
      .append($('<i aria-hidden="true">').addClass('fas fa-' + icon))
      .append($('<span dir="auto">').text(text));
  };
  var list = $('<ul class="lfm-result">');
  if (success) {
    list.append(line('ok', 'circle-check', success));
  }
  (Array.isArray(errors) ? errors : [errors]).forEach(function (error) {
    list.append(line('error', 'circle-exclamation', error));
  });
  return list;
}

$(document).ready(function () {
  // Actions for selected items live in the selection tray at the bottom.
  actions.forEach(function (action) {
    $('#selection-actions').append(
      $('<button type="button">').addClass('lfm-tray-btn d-none')
        .toggleClass('lfm-tray-btn-danger', action.name === 'trash')
        .attr('data-action', action.name)
        .attr('data-multiple', action.multiple)
        .append($('<i aria-hidden="true">').addClass('fas fa-' + action.icon))
        .append($('<span>').text(action.label))
    );
  });

  sortings.forEach(function (sort) {
    $('#nav-buttons .dropdown-menu').append(
      $('<button type="button">').addClass('dropdown-item').attr('data-sortby', sort.by)
        .append($('<i>').addClass('fas fa-fw fa-' + sort.icon))
        .append($('<span>').text(sort.label))
        .click(function() {
          sort_type = sort.by;
          sort_dir = natural_sort_dir[sort.by] || 'asc';
          updateSortMenu();
          loadItems();
        })
    );
  });

  $('#nav-buttons .dropdown-menu').append($('<div class="dropdown-divider">'));
  [
    { dir: 'asc', icon: 'arrow-down-short-wide', label: lang['nav-sort-asc'] || '↑' },
    { dir: 'desc', icon: 'arrow-down-wide-short', label: lang['nav-sort-desc'] || '↓' }
  ].forEach(function (direction) {
    $('#nav-buttons .dropdown-menu').append(
      $('<button type="button">').addClass('dropdown-item').attr('data-sortdir', direction.dir)
        .append($('<i>').addClass('fas fa-fw fa-' + direction.icon))
        .append($('<span>').text(direction.label))
        .click(function () {
          sort_dir = direction.dir;
          updateSortMenu();
          loadItems();
        })
    );
  });

  updateSortMenu();
  loadFolders();
  performLfmRequest('errors')
    .done(function (response) {
      JSON.parse(response).forEach(function (message) {
        $('#alerts').append(
          $('<div>').addClass('alert alert-warning')
            .append($('<i>').addClass('fas fa-exclamation-circle'))
            .append(document.createTextNode(' ' + message))
        );
      });
    });

  // Open the upload dialog only when files are dragged in, not text or links.
  // Files dropped anywhere on the page are uploaded instead of being opened
  // by the browser (which would leave the file manager).
  var isFileDrag = function (e) {
    var types = e.originalEvent && e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.types;
    return !!types && Array.prototype.indexOf.call(types, 'Files') !== -1;
  };

  $(window).on('dragenter', function (e) {
    if (!isFileDrag(e)) return;
    // Don't cover another open dialog (rename, crop, preview...).
    if (!$('.modal.show').not('#uploadModal').length) {
      $('#uploadModal').modal('show');
    }
  });

  $(window).on('dragover', function (e) {
    if (isFileDrag(e)) e.preventDefault();
  });

  $(window).on('drop', function (e) {
    if (!isFileDrag(e)) return;
    e.preventDefault();
    // Drops on the drop area itself are handled by Dropzone.
    if ($(e.target).closest('#uploadForm').length) return;
    var dropzone = window.Dropzone && Dropzone.instances[0];
    var files = e.originalEvent.dataTransfer.files || [];
    if (!dropzone || !$('#uploadModal').hasClass('show')) return;
    Array.prototype.forEach.call(files, function (file) { dropzone.addFile(file); });
  });

  if (usingWysiwygEditor()) {
    $('.multiple-selection-toggle-label').hide();
  }
});

// ======================
// ==  Navbar actions  ==
// ======================

$('#cancel_selection').click(clearSelected);

$('#multiple-selection-toggle').change(function () {
  multi_selection_enabled = $(this).is(':checked');
});

$('#to-previous').click(function () {
  var previous_dir = getPreviousDir();
  if (previous_dir == '') return;
  goTo(previous_dir);
});

function toggleMobileTree(should_display) {
  if (should_display === undefined) {
    should_display = !$('body').hasClass('lfm-tree-open');
  }
  $('body').toggleClass('lfm-tree-open', should_display);
  $('#show_tree').attr('aria-expanded', should_display ? 'true' : 'false');
  // While open on a phone, the drawer behaves like a dialog.
  if (should_display) {
    $('#sidebar').attr({ role: 'dialog', 'aria-modal': 'true' });
  } else {
    $('#sidebar').removeAttr('role aria-modal');
  }

  // Move focus into the drawer when it opens, and back to the menu button when it closes.
  if (should_display) {
    setTimeout(function () { $('#sidebar').find('button, a[href]').first().trigger('focus'); }, 50);
  } else if ($('#sidebar').has(document.activeElement).length) {
    $('#show_tree').trigger('focus');
  }
}

$(document).on('keydown', function (e) {
  if (!$('body').hasClass('lfm-tree-open') || $('.modal.show').length) return;

  if (e.key === 'Escape') {
    toggleMobileTree(false);
  } else if (e.key === 'Tab') {
    // Keep the keyboard inside the open drawer.
    var focusable = $('#sidebar').find('button, a[href], [tabindex="0"]').filter(':visible');
    if (!focusable.length) return;
    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (!$('#sidebar').has(document.activeElement).length) {
      e.preventDefault();
      first.focus();
    } else if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }
});

// Give the keyboard back to whatever opened a dialog once it closes.
$(document).on('show.bs.modal', '.modal', function () {
  var opener = document.activeElement;
  $(this).data('lfm-opener', opener && opener !== document.body ? opener : null);
});
$(document).on('hidden.bs.modal', '.modal', function () {
  var opener = $(this).data('lfm-opener');
  $(this).removeData('lfm-opener');
  if ($('.modal.show').length) return;
  if (opener && document.body.contains(opener) && $(opener).is(':visible')) {
    opener.focus();
  } else {
    var first_item = $('#content [data-id]').first();
    if (first_item.length && $.contains(document.body, document.activeElement) === false) {
      first_item.trigger('focus');
    }
  }
});

$('#tree-backdrop, #close_tree').click(function () {
  toggleMobileTree(false);
});

// The folders stay on screen in a wide window: a drawer left open would keep
// holding the keyboard.
if (window.matchMedia) {
  $(window).on('resize', function () {
    if ($('body').hasClass('lfm-tree-open') && window.matchMedia('(min-width: 768px)').matches) {
      toggleMobileTree(false);
    }
  });
}

function updateSortMenu() {
  $('#nav-buttons [data-sortby]').each(function () {
    var active = $(this).attr('data-sortby') === sort_type;
    $(this).toggleClass('active', active).attr('aria-current', active ? 'true' : null);
    if (active) {
      $('.lfm-sort-label').text($(this).text());
    }
  });
  $('#nav-buttons [data-sortdir]').each(function () {
    var active = $(this).attr('data-sortdir') === sort_dir;
    $(this).toggleClass('active', active).attr('aria-current', active ? 'true' : null);
  });
  $('#nav-buttons .dropdown > button > i')
    .removeClass('fa-sort-amount-down fa-arrow-down-short-wide fa-arrow-down-wide-short')
    .addClass(sort_dir === 'desc' ? 'fa-arrow-down-wide-short' : 'fa-arrow-down-short-wide');
}

$('#refresh').click(refresh);

$('#show_tree').click(function (e) {
  toggleMobileTree();
});

$(document).on('click', '[data-open-upload]', function () {
  $('#uploadModal').modal('show');
});

$(document).on('click', '#add-folder', function () {
  dialog(lang['message-name'], '', createFolder);
});

$(document).on('click', '#upload', function () {
  $('#uploadModal').modal('show');
});

$(document).on('click', '[data-display]', function() {
  show_list = $(this).data('display');
  loadItems();
});

$(document).on('click', '#keyword-button', function() {
  loadItems();
});

$(document).on('click', '#keyword-reset-button', function() {
  $('#keyword').val('').trigger('focus');
  $('.lfm-search').removeClass('has-value');
  loadItems();
});

$(document).on('keydown', '#keyword', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    clearTimeout(search_timer);
    loadItems();
  }

  if (e.key === 'Escape') {
    e.stopPropagation();
    clearTimeout(search_timer);
    $(this).val('');
    $('.lfm-search').removeClass('has-value');
    loadItems();
  }
});

// Search while typing, but wait until the user pauses to avoid a request per key.
$(document).on('input', '#keyword', function() {
  $('.lfm-search').toggleClass('has-value', $(this).val() !== '');
  clearTimeout(search_timer);
  search_timer = setTimeout(function () {
    loadItems();
  }, 350);
});

// Keyboard shortcuts outside of text fields and dialogs.
$(document).on('keydown', function (e) {
  if (e.defaultPrevented || $(e.target).is('input, textarea, select')
      || $(e.target).closest('.modal').length || $('.modal.show').length || $('body').hasClass('modal-open')) {
    return;
  }

  if (e.key === 'Escape' && selected.length) {
    clearSelected();
  } else if (e.key === 'Delete' && selected.length) {
    e.preventDefault();
    trash(getSelectedItems());
  }
});

$(document).on('click', '[data-action]', function() {
  window[$(this).data('action')]($(this).data('multiple') ? getSelectedItems() : getOneSelectedElement());
});

// ==========================
// ==  Multiple Selection  ==
// ==========================

function toggleSelected (e) {
  // The second click of a double-click must not undo the first one.
  if (e.originalEvent && e.originalEvent.detail > 1) {
    return;
  }

  // Ctrl/Cmd + click adds to the selection, as in a desktop file browser.
  var add_to_selection = (e.ctrlKey || e.metaKey) && !usingWysiwygEditor();
  if (!multi_selection_enabled && !add_to_selection) {
    selected = [];
  }

  var sequence = $(e.target).closest('a').data('id');
  var element_index = selected.indexOf(sequence);
  if (element_index === -1) {
    selected.push(sequence);
  } else {
    selected.splice(element_index, 1);
  }

  updateSelectedStyle();
}

function clearSelected () {
  selected = [];
  updateSelectedStyle();
}

function updateSelectedStyle() {
  items.forEach(function (item, index) {
    var is_selected = selected.indexOf(index) > -1;
    $('[data-id=' + index + ']')
      .attr('aria-pressed', is_selected ? 'true' : 'false')
      .find('.square')
      .toggleClass('selected', is_selected);
  });
  toggleActions();
}

function getOneSelectedElement(orderOfItem) {
  var index = orderOfItem !== undefined ? orderOfItem : selected[0];
  return items[index];
}

function getSelectedItems() {
  return selected.reduce(function (arr_objects, id) {
    arr_objects.push(getOneSelectedElement(id));
    return arr_objects
  }, []);
}

function toggleActions() {
  var one_selected = selected.length === 1;
  var many_selected = selected.length >= 1;
  var only_image = getSelectedItems()
    .filter(function (item) { return !item.is_image; })
    .length === 0;
  var only_file = getSelectedItems()
    .filter(function (item) { return !item.is_file; })
    .length === 0;

  $('[data-action=use]').toggleClass('d-none', !(many_selected && only_file));
  $('[data-action=rename]').toggleClass('d-none', !one_selected);
  $('[data-action=preview]').toggleClass('d-none', !(many_selected && only_file));
  $('[data-action=move]').toggleClass('d-none', !many_selected);
  $('[data-action=download]').toggleClass('d-none', !(many_selected && only_file));
  $('[data-action=resize]').toggleClass('d-none', !(one_selected && only_image));
  $('[data-action=crop]').toggleClass('d-none', !(one_selected && only_image));
  $('[data-action=trash]').toggleClass('d-none', !many_selected);
  $('[data-action=openfolder]').toggleClass('d-none', !one_selected || only_file);
  $('#cancel_selection').toggleClass('d-none', selected.length === 0);
  $('#actions').toggleClass('d-none', selected.length === 0);
  $('body').toggleClass('lfm-has-selection', selected.length !== 0);
  $('#selection-count').text(selected.length
    ? (lang['message-selected'] || ':count').replace(':count', selected.length)
    : '');
  makeRoomForTray();
}

// The tray covers the bottom of the page: leave space for it under the files,
// and keep the item that was just selected in view.
function makeRoomForTray() {
  if (!selected.length) return;

  // Measured without its position on screen: the tray may still be sliding in.
  var tray = $('#actions')[0];
  var tray_top = window.innerHeight - tray.offsetHeight - (parseFloat(getComputedStyle(tray).bottom) || 0);
  document.documentElement.style.setProperty('--lfm-tray-height', tray.offsetHeight + 'px');

  var item = $('#content > [data-id=' + selected[selected.length - 1] + ']')[0];
  var hidden = item ? item.getBoundingClientRect().bottom + 12 - tray_top : 0;
  if (hidden > 0) {
    window.scrollBy(0, hidden);
  }
}

// ======================
// ==  Folder actions  ==
// ======================

$(document).on('click', '#tree a', function (e) {
  e.preventDefault();
  goTo($(e.target).closest('a').attr('data-path'));
  toggleMobileTree(false);
});

function goTo(new_dir) {
  $('#working_dir').val(new_dir);
  // A search belongs to one folder: start the next folder unfiltered.
  clearTimeout(search_timer);
  $('#keyword').val('');
  $('.lfm-search').removeClass('has-value');
  loadItems();
}

// The top folder (own or shared) that holds a folder. A user's own folder can
// be several levels deep, such as "/admins/3": what is above it is closed.
function getRootDir(dir) {
  var root = '';
  $('#tree .nav-item:not(.sub-item) > [data-path]').each(function () {
    var path = $(this).attr('data-path');
    if ((dir + '/').indexOf(path + '/') === 0 && path.length > root.length) {
      root = path;
    }
  });
  return root;
}

function getPreviousDir() {
  var working_dir = $('#working_dir').val();
  if (working_dir === getRootDir(working_dir)) return '';
  return working_dir.substring(0, working_dir.lastIndexOf('/'));
}

function setOpenFolders() {
  $('#tree [data-path]').each(function (index, folder) {
    // close folders that are not parent
    var should_open = ($('#working_dir').val() + '/').startsWith($(folder).data('path') + '/');
    $(folder).children('i')
      .toggleClass('fa-folder-open', should_open)
      .toggleClass('fa-folder', !should_open);
  });

  var working_dir = $('#working_dir').val();
  $('#tree .nav-item').removeClass('active');
  $('#tree [data-path]').filter(function () {
    return $(this).attr('data-path') === working_dir;
  }).parent('.nav-item').addClass('active');
}

// ====================
// ==  Ajax actions  ==
// ====================

function performLfmRequest(url, parameter, type, method) {
  var data = defaultParameters();
  method = method || 'GET';

  if (parameter != null) {
    $.each(parameter, function (key, value) {
      data[key] = value;
    });
  }

  return $.ajax({
    type: method,
    beforeSend: function(request) {
      var token = getUrlParam('token');
      if (token !== null) {
        request.setRequestHeader("Authorization", 'Bearer ' + token);
      }
      if (method !== 'GET') {
        request.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
      }
    },
    dataType: type || 'text',
    url: lfm_route + '/' + url,
    data: data,
    cache: false
  }).fail(function (jqXHR, textStatus, errorThrown) {
    if (textStatus === 'abort') {
      return;
    }
    displayErrorResponse(jqXHR);
  });
}

// Actions that change files are sent as POST with the CSRF token.
function performLfmPost(url, parameter) {
  return performLfmRequest(url, parameter, 'text', 'POST');
}

function displayErrorResponse(jqXHR) {
  var message;
  try {
    message = JSON.parse(jqXHR.responseText);
  } catch (e) {
    message = jqXHR.responseText || jqXHR.statusText;
  }
  if (typeof message === 'object' && !Array.isArray(message) && message !== null) {
    message = message.message;
  }
  // An error page (HTML) or an empty answer says nothing useful to the user.
  if (!message || (typeof message === 'string' && /^\s*<(!doctype|html)/i.test(message))) {
    var known = { 401: 'error-session', 403: 'error-forbidden', 419: 'error-session' };
    message = lang[known[jqXHR.status]]
      || (lang['error-other'] || '') + [jqXHR.status || '', jqXHR.statusText].join(' ').trim();
  }
  notify(resultHtml(message));
}

var refreshFoldersAndItems = function (data) {
  loadFolders();
  if (data != 'OK') {
    notify(resultHtml(parseMessages(data)));
  }
};

// The crop and resize views register a cleanup (Cropper instance, observers)
// that must run before their markup is replaced.
function destroyEditor() {
  if (typeof window.lfmEditorCleanup === 'function') {
    try { window.lfmEditorCleanup(); } catch (e) {}
  }
  window.lfmEditorCleanup = null;
}

var hideNavAndShowEditor = function (data) {
  $('body').addClass('lfm-editing');
  destroyEditor();
  $('#content').html(data).removeAttr('class').addClass('lfm-editor');
  $('#pagination').html('');
  clearSelected();
  window.scrollTo(0, 0);
}

// The server sends one message or a JSON list of them.
function parseMessages(data) {
  try {
    var parsed = JSON.parse(data);
    return Array.isArray(parsed) || typeof parsed === 'string' ? parsed : data;
  } catch (e) {
    return data;
  }
}

// Read the folders and the current folder again, keeping the page and search.
function refresh() {
  var button = $('#refresh');
  if (button.hasClass('is-loading')) return;

  button.addClass('is-loading').attr('aria-busy', 'true');
  var started = Date.now();
  loadFolders(current_page).always(function () {
    // Long enough to be seen, even when the answer is instant.
    setTimeout(function () {
      button.removeClass('is-loading').removeAttr('aria-busy');
    }, Math.max(0, 600 - (Date.now() - started)));
  });
}

function loadFolders(page) {
  return performLfmRequest('folders', {}, 'html')
    .then(function (data) {
      $('#tree').html(data);
      return loadItems(page);
    });
}

function generatePaginationHTML(el, args) {
  var template = '<li class="page-item"><\/li>';
  var linkTemplate = '<button type="button" class="page-link"><\/button>';
  var currentPage = args.currentPage;
  var totalPage = args.totalPage;
  var rangeStart = args.rangeStart;
  var rangeEnd = args.rangeEnd;
  var i;

  // Disable page range, display all the pages
  if (args.pageRange === null) {
    for (i = 1; i <= totalPage; i++) {
      var button = $(template)
        .attr('data-num', i)
        .append($(linkTemplate).html(i));
      if (i == currentPage) {
        button.addClass('active').children('.page-link').attr('aria-current', 'page');
      }
      el.append(button);
    }

    return;
  }

  if (rangeStart <= 3) {
    for (i = 1; i < rangeStart; i++) {
      var button = $(template)
        .attr('data-num', i)
        .append($(linkTemplate).html(i));
      if (i == currentPage) {
        button.addClass('active').children('.page-link').attr('aria-current', 'page');
      }
      el.append(button);
    }
  } else {
    var button = $(template)
      .attr('data-num', 1)
      .append($(linkTemplate).html(1));
    el.append(button);

    var button = $(template)
      .addClass('disabled')
      .append($('<span class="page-link" aria-hidden="true">').text('…'));
    el.append(button);
  }

  for (i = rangeStart; i <= rangeEnd; i++) {
    var button = $(template)
      .attr('data-num', i)
      .append($(linkTemplate).html(i));
    if (i == currentPage) {
      button.addClass('active').children('.page-link').attr('aria-current', 'page');
    }
    el.append(button);
  }

  if (rangeEnd >= totalPage - 2) {
    for (i = rangeEnd + 1; i <= totalPage; i++) {
      var button = $(template)
        .attr('data-num', i)
        .append($(linkTemplate).html(i));
      el.append(button);
    }
  } else {
    var button = $(template)
      .addClass('disabled')
      .append($('<span class="page-link" aria-hidden="true">').text('…'));
    el.append(button);

    var button = $(template)
      .attr('data-num', totalPage)
      .append($(linkTemplate).html(totalPage));
    el.append(button);
  }
}

function createPagination(paginationSetting) {
  var el = $('<ul class="pagination"></ul>');

  var currentPage = paginationSetting.current_page;
  // Fewer page buttons on phones so the row fits the screen.
  var pageRange = window.matchMedia && window.matchMedia('(max-width: 575.98px)').matches ? 1 : 5;
  var totalPage = Math.ceil(paginationSetting.total / paginationSetting.per_page);

  // One page needs no page links.
  if (totalPage <= 1) {
    return;
  }

  var rangeStart = currentPage - pageRange;
  var rangeEnd = currentPage + pageRange;

  if (rangeEnd > totalPage) {
    rangeEnd = totalPage;
    rangeStart = totalPage - pageRange * 2;
    rangeStart = rangeStart < 1 ? 1 : rangeStart;
  }

  if (rangeStart <= 1) {
    rangeStart = 1;
    rangeEnd = Math.min(pageRange * 2 + 1, totalPage);
  }

  generatePaginationHTML(el, {
    totalPage: totalPage,
    currentPage: currentPage,
    pageRange: pageRange,
    rangeStart: rangeStart,
    rangeEnd: rangeEnd
  });

  $('#pagination').append(el);
}

function loadItems(page, from_pagination) {
  loading(true);
  var keyword = $('#keyword').val();

  // Only the latest request matters: cancel the previous one so an old,
  // slower response cannot overwrite the newer result.
  if (items_request) {
    items_request.abort();
  }

  current_page = Number(page) || 1;
  items_request = performLfmRequest('jsonitems', { show_list: show_list, sort_type: sort_type, sort_dir: sort_dir, page: page || 1, keyword: keyword }, 'html');
  items_request
    .always(function (data, textStatus) {
      if (textStatus !== 'abort') {
        items_request = null;
        loading(false);
      }
    })
    .fail(function (jqXHR, textStatus) {
      // The folder didn't open: stay in the one that is on the screen, so an
      // upload or a new folder doesn't go to the wrong place.
      if (textStatus !== 'abort' && loaded_dir !== null) {
        $('#working_dir').val(loaded_dir);
      }
    })
    .done(function (data) {
      selected = [];
      var response = JSON.parse(data);
      var working_dir = response.working_dir;
      items = response.items;

      // Everything on the last page was deleted: show the page before it.
      if (!items.length && response.paginator && response.paginator.total > 0 && current_page > 1) {
        loadItems(Math.ceil(response.paginator.total / response.paginator.per_page));
        return;
      }

      var hasItems = items.length !== 0;
      var hasPaginator = !!response.paginator;
      $('#empty').toggleClass('d-none', hasItems);
      if (thumb_observer) {
        thumb_observer.disconnect();
      }
      destroyEditor();
      $('#content').html('').removeAttr('class');
      $('[data-display]').each(function () {
        $(this).attr('aria-pressed', $(this).attr('data-display') === response.display ? 'true' : 'false');
      });
      $('#pagination').html('').removeAttr('class');

      if (hasItems) {
        $('#content').addClass(response.display);

        items.forEach(function (item, index) {
          var template = $('#item-template').clone()
            .removeAttr('id class')
            .attr('data-id', index)
            .attr('tabindex', 0)
            .attr('role', 'button')
            .attr('aria-pressed', 'false')
            .attr('aria-label', item.name)
            .click(toggleSelected)
            .dblclick(function (e) {
              // Make sure the double-clicked item is the one being used.
              if (selected.indexOf(index) === -1) {
                if (!multi_selection_enabled) {
                  selected = [];
                }
                selected.push(index);
                updateSelectedStyle();
              }
              openItem(item);
            })
            .keydown(function (e) {
              if (e.key === 'Enter') {
                e.preventDefault();
                if (selected.indexOf(index) === -1) {
                  toggleSelected(e);
                }
                openItem(item);
              } else if (e.key === ' ') {
                e.preventDefault();
                toggleSelected(e);
              }
            });

          // Folders always use the icon; the server's folder.png doesn't match the design.
          var has_thumb = item.is_file && item.thumb_url;
          if (!item.is_file) {
            var image = $('<i aria-hidden="true">').addClass('fas fa-folder lfm-folder-glyph');
          } else if (has_thumb) {
            var image = $('<div>').attr('data-thumb', versionedUrl(item.thumb_url, item.time));
          } else {
            var icon = $('<div>').addClass('ico');
            var image = $('<div>').addClass('mime-icon ico-' + item.icon).append(icon);
          }

          template.find('.square').append(image);
          template.find('.item_name').text(item.name);
          template.attr('title', item.name);
          template.find('time').text(item.time ? formatTime(item.time) : '');
          // "1.00 kB" reads better as "1 kB".
          template.find('.item_size').text(item.is_file && item.size ? String(item.size).replace(/\.00(?= )/, '') : '');

          $('#content').append(template);

          if (has_thumb) {
            if (thumb_observer) {
              thumb_observer.observe(image[0]);
            } else {
              showThumb(image[0]);
            }
          }
        });
      }

      if (hasPaginator) {
        createPagination(response.paginator);

        $('#pagination button.page-link').on('click', function(event) {
          event.preventDefault();
          if ($(this).attr('aria-current')) return false;

          loadItems($(this).closest('li')[0].getAttribute('data-num'), true);

          return false;
        });
      }

      $('body').removeClass('lfm-editing');

      // After a page change, start at the top of the new page.
      if (from_pagination === true) {
        var first_item = $('#content [data-id]').first();
        if (first_item.length) {
          first_item[0].scrollIntoView({ block: 'nearest' });
          first_item.trigger('focus');
        }
      }

      $('#working_dir').val(working_dir);
      loaded_dir = working_dir;
      var breadcrumbs = [];
      var breadcrumb_dirs = [];
      var root_dir = getRootDir(working_dir);
      if (root_dir) {
        // The top folder is one step with its own name, however deep it is.
        breadcrumbs.push($('#tree [data-path]').filter(function () {
          return $(this).attr('data-path') === root_dir;
        }).first().text().trim());
        breadcrumb_dirs.push(root_dir);
      }
      var inner_dir = root_dir;
      working_dir.slice(root_dir.length).split('/').filter(function (e) { return e; }).forEach(function (segment) {
        inner_dir += '/' + segment;
        breadcrumbs.push(segment);
        breadcrumb_dirs.push(inner_dir);
      });

      $('#current_folder').text(breadcrumbs[breadcrumbs.length - 1]);
      $('#breadcrumbs > ol').html('');
      breadcrumbs.forEach(function (breadcrumb, index) {
        var li = $('<li>').addClass('breadcrumb-item');

        if (index === breadcrumbs.length - 1) {
          li.addClass('active').attr('aria-current', 'page').text(breadcrumb);
        } else {
          // A real button, so the path can be used from the keyboard too.
          li.append($('<button type="button">').text(breadcrumb).click(function () {
            goTo(breadcrumb_dirs[index]);
          }));
        }

        $('#breadcrumbs > ol').append(li);
      });

      var atRootFolder = getPreviousDir() == '';
      $('#to-previous').toggleClass('d-none', atRootFolder);
      setOpenFolders();
      toggleActions();
    });

  return items_request;
}

// Dates follow the page language (e.g. Arabic dates on an Arabic page).
function formatTime(timestamp) {
  var date = new Date(timestamp * 1000);
  try {
    return date.toLocaleString(document.documentElement.lang || undefined, { dateStyle: 'medium', timeStyle: 'short' });
  } catch (e) {
    return date.toLocaleString();
  }
}

function openItem(item) {
  if (item.is_file) {
    use(getSelectedItems());
  } else {
    goTo(item.url);
  }
}

function loading(show_loading) {
  $('#loading').toggleClass('d-none', !show_loading);
}

function createFolder(folder_name) {
  performLfmPost('newfolder', {name: folder_name})
    .done(refreshFoldersAndItems);
}

// ==================================
// ==         File Actions         ==
// ==================================

function rename(item) {
  dialog(lang['message-rename'], item.name, function (new_name) {
    performLfmPost('rename', {
      file: item.name,
      new_name: new_name
    }).done(refreshFoldersAndItems);
  });
}

function trash(items) {
  confirm(lang['message-delete'], function () {
    deleteItems(items.map(function (item) { return item.name; }));
  });
}

// "recursive" lists the folders the user agreed to delete with their contents.
function deleteItems(names, recursive) {
  if (window.is_deleting) {
    return
  }
  window.is_deleting = true
  $('#confirm-button-yes').toggleClass('disabled', is_deleting)
  performLfmPost('delete', {
    items: names,
    recursive: recursive || [],
    details: 1
  }).done(function (data) {
    if (data == 'OK') return;

    var report = null;
    try { report = JSON.parse(data); } catch (e) {}
    if (report && !Array.isArray(report) && typeof report === 'object') {
      showDeleteReport(report);
    } else {
      notify(resultHtml(parseMessages(data)));
    }
  }).fail(function (jqXHR) {
    // An older server answer: a list of messages for the refused items.
    var errors = parseMessages(jqXHR.responseText);
    if (Array.isArray(errors)) {
      var deleted = names.length - errors.length;
      notify(resultHtml(errors, deleted > 0
        ? (lang['message-deleted'] || ':count').replace(':count', deleted)
        : null));
    }
  }).always(function () {
    // Always show the real state, also after an error.
    loadFolders(current_page);
    window.is_deleting = false
    $('#confirm-button-yes').toggleClass('disabled', is_deleting)
  })
}

// Says what was deleted and what wasn't. Folders that still hold files are
// listed by name, with one clear button to delete them and their contents.
function showDeleteReport(report) {
  var errors = report.errors || [];
  var kept = report.not_empty || [];
  if (!errors.length && !kept.length) return;

  var body = $('<div class="lfm-report">');
  if (errors.length || report.deleted > 0) {
    body.append(resultHtml(errors, report.deleted > 0
      ? (lang['message-deleted'] || ':count').replace(':count', report.deleted)
      : null));
  }

  if (kept.length) {
    var folders = $('<ul class="lfm-ask-list">');
    kept.forEach(function (folder) {
      folders.append($('<li>')
        .append($('<i class="fas fa-folder" aria-hidden="true">'))
        .append($('<span class="lfm-ask-name" dir="auto">').text(folder.name))
        .append($('<span class="lfm-ask-count">')
          .append($('<i class="far fa-file" aria-hidden="true">'))
          .append(document.createTextNode(' ' + folder.files))));
    });

    var kept_names = kept.map(function (folder) { return folder.name; });
    body.append($('<div class="lfm-ask">')
      .append($('<p>').text(lang['message-delete-folder'] || lang['error-delete-folder']))
      .append(folders)
      .append($('<button type="button" class="btn btn-danger">')
        .append($('<i class="fas fa-trash-alt" aria-hidden="true">'))
        .append($('<span>').text(lang['btn-delete-all'] || lang['menu-delete']))
        .click(function () {
          hideModal('#notify');
          deleteItems(kept_names, kept_names);
        })));
  }

  notify(body);
}

function crop(item) {
  performLfmRequest('crop', {img: item.name})
    .done(hideNavAndShowEditor);
}

function resize(item) {
  performLfmRequest('resize', {img: item.name})
    .done(hideNavAndShowEditor);
}

function download(items) {
  items.forEach(function (item, index) {
    var data = defaultParameters();

    data['file'] = item.name;

    var token = getUrlParam('token');
    if (token) {
      data['token'] = token;
    }

    setTimeout(function () {
      location.href = lfm_route + '/download?' + $.param(data);
    }, index * 100);
  });
}

function openfolder(item) {
  goTo(item.url);
}

function preview(items) {
  var carousel = $('#carouselTemplate').clone().attr('id', 'previewCarousel').removeClass('d-none');
  var imageTemplate = carousel.find('.carousel-item').clone().removeClass('active');
  var indicatorTemplate = carousel.find('.carousel-indicators > button').clone().removeClass('active');
  carousel.children('.carousel-inner').html('');
  carousel.children('.carousel-indicators').html('');
  carousel.children('.carousel-indicators,.carousel-control-prev,.carousel-control-next').toggle(items.length > 1);

  items.forEach(function (item, index) {
    var carouselItem = imageTemplate.clone()
      .addClass(index === 0 ? 'active' : '');

    if (item.thumb_url) {
      carouselItem.find('.carousel-image').css('background-image', cssUrl(versionedUrl(item.url, item.time)));
    } else {
      carouselItem.find('.carousel-image').replaceWith(
        $('<div class="carousel-file" aria-hidden="true">').append($('<i class="fas fa-file">'))
      );
    }

    carouselItem.find('.carousel-label').attr('target', '_blank').attr('href', item.url)
      .text(item.name)
      .append($('<i class="fas fa-up-right-from-square ms-2" aria-hidden="true"></i>'));

    carousel.children('.carousel-inner').append(carouselItem);

    var carouselIndicator = indicatorTemplate.clone()
      .addClass(index === 0 ? 'active' : '')
      .attr('data-bs-slide-to', index)
      .attr('aria-label', String(index + 1));
    carousel.children('.carousel-indicators').append(carouselIndicator);
  });

  notify(carousel);

  // Free the slideshow when the dialog closes so the next preview starts clean.
  $('#notify').one('hidden.bs.modal', function () {
    var instance = window.bootstrap && bootstrap.Carousel.getInstance(carousel[0]);
    if (instance) instance.dispose();
    $(this).find('.modal-body').empty();
  });

  // Creating the instance turns on Bootstrap's swipe support for touch screens.
  if (window.bootstrap && items.length > 1) {
    bootstrap.Carousel.getOrCreateInstance(carousel[0], { ride: false, touch: true });
  }
}

function move(items) {
  // The server answers with the folder picker (HTML built by Blade).
  performLfmRequest('move', { items: items.map(function (item) { return item.name; }) })
    .done(function (html) {
      notify(html);
    });
}

function getUrlParam(paramName) {
  var reParam = new RegExp('(?:[\?&]|&)' + paramName + '=([^&]+)', 'i');
  var match = window.location.search.match(reParam);
  if (!match || match.length < 2) {
    return null;
  }
  try {
    return decodeURIComponent(match[1].replace(/\+/g, ' '));
  } catch (e) {
    return match[1];
  }
}

function use(items) {
  if (!items || !items.length) {
    return;
  }

  function useTinymce3(url) {
    if (!usingTinymce3()) { return; }

    var win = tinyMCEPopup.getWindowArg("window");
    win.document.getElementById(tinyMCEPopup.getWindowArg("input")).value = url;
    if (typeof(win.ImageDialog) != "undefined") {
      // Update image dimensions
      if (win.ImageDialog.getImageData) {
        win.ImageDialog.getImageData();
      }

      // Preview if necessary
      if (win.ImageDialog.showPreviewImage) {
        win.ImageDialog.showPreviewImage(url);
      }
    }
    tinyMCEPopup.close();
  }

  function useTinymce4AndColorbox(url) {
    if (!usingTinymce4AndColorbox()) { return; }

    parent.document.getElementById(getUrlParam('field_name')).value = url;

    if(typeof parent.tinyMCE !== "undefined") {
      parent.tinyMCE.activeEditor.windowManager.close();
    }
    if(typeof parent.$.fn.colorbox !== "undefined") {
      parent.$.fn.colorbox.close();
    }
  }

  function useTinymce5(url){
    if (!usingTinymce5()) { return; }

    parent.postMessage({
      mceAction: 'insert',
      content: url
    });

    parent.postMessage({ mceAction: 'close' });
  }

  function useCkeditor3(url) {
    if (!usingCkeditor3()) { return; }

    if (window.opener) {
      // Popup
      window.opener.CKEDITOR.tools.callFunction(getUrlParam('CKEditorFuncNum'), url);
    } else {
      // Modal (in iframe)
      parent.CKEDITOR.tools.callFunction(getUrlParam('CKEditorFuncNum'), url);
      parent.CKEDITOR.tools.callFunction(getUrlParam('CKEditorCleanUpFuncNum'));
    }
  }

  function useFckeditor2(url) {
    if (!usingFckeditor2()) { return; }

    var p = url;
    var w = data['Properties']['Width'];
    var h = data['Properties']['Height'];
    window.opener.SetUrl(p,w,h);
  }

  var url = items[0].url;
  var callback = getUrlParam('callback');
  var useFileSucceeded = true;

  if (usingWysiwygEditor()) {
    useTinymce3(url);

    useTinymce4AndColorbox(url);

    useTinymce5(url);

    useCkeditor3(url);

    useFckeditor2(url);
  } else if (callbackTarget(callback)) {
    callbackTarget(callback)[callback](getSelectedItems());
  } else if (window.opener) { // standalone button or other situations
    window.opener.SetUrl(getSelectedItems());
  } else {
    useFileSucceeded = false;
  }

  if (useFileSucceeded) {
    if (window.opener) {
      window.close();
    }
  } else {
    console.log('window.opener not found');
    // No editor found, open/download file using browser's default method
    window.open(url);
  }
}
//end useFile

// The "callback" address parameter may only name a plain function on the page
// that opened the file manager (iframe parent or popup opener).
function callbackTarget(callback) {
  if (typeof callback !== 'string' || !/^[A-Za-z_$][\w$]*$/.test(callback)) {
    return null;
  }

  var targets = [];
  if (window.parent && window.parent !== window) targets.push(window.parent);
  if (window.opener) targets.push(window.opener);

  for (var i = 0; i < targets.length; i++) {
    try {
      if (typeof targets[i][callback] === 'function') {
        return targets[i];
      }
    } catch (e) {
      // A page on another origin can't be used.
    }
  }

  return null;
}

// ==================================
// ==     WYSIWYG Editors Check    ==
// ==================================

function usingTinymce3() {
  return !!window.tinyMCEPopup;
}

function usingTinymce4AndColorbox() {
  return !!getUrlParam('field_name') && getUrlParam('editor') != 'tinymce5';
}

function usingTinymce5(){
    return !!getUrlParam('editor');
}

function usingCkeditor3() {
  return !!getUrlParam('CKEditor') || !!getUrlParam('CKEditorCleanUpFuncNum');
}

function usingFckeditor2() {
  return window.opener && typeof data != 'undefined' && data['Properties']['Width'] != '';
}

function usingWysiwygEditor() {
  return usingTinymce3() || usingTinymce4AndColorbox() || usingTinymce5() || usingCkeditor3() || usingFckeditor2();
}

// ==================================
// ==            Others            ==
// ==================================

function defaultParameters() {
  return {
    working_dir: $('#working_dir').val(),
    type: $('#type').val(),
  };
}

function notify(body) {
  $('#notify').modal('show').find('.modal-body').html(body);
}

function confirm(body, callback) {
  $('#confirm').find('.btn-primary').toggle(callback !== undefined);
  $('#confirm').find('.btn-primary').off('click').on('click', callback);
  $('#confirm').modal('show').find('.modal-body').html(body);
}

// Bootstrap ignores hide() while a dialog is still opening, which left the
// dialog on screen when Enter was pressed right away. Close it as soon as the
// opening finishes in that case.
function hideModal(selector) {
  var element = $(selector)[0];
  if (!element) return;

  var retry = function () { $(element).modal('hide'); };
  var cleanup = function () { element.removeEventListener('shown.bs.modal', retry); };
  element.addEventListener('shown.bs.modal', retry, { once: true });
  element.addEventListener('hidden.bs.modal', cleanup, { once: true });
  $(element).modal('hide');
}

function dialog(title, value, callback) {
  var input = $('#dialog').find('input');
  var submitted = false;
  var submit = function () {
    // A second Enter (or Enter + click) must not send the request twice.
    if (submitted) return;
    submitted = true;
    hideModal('#dialog');
    callback(input.val());
  };

  input.val(value);
  $('#dialog').off('shown.bs.modal').on('shown.bs.modal', function () {
    input.trigger('focus').trigger('select');
  });
  $('#dialog').find('.btn-primary').off('click').on('click', submit);
  input.off('keydown').on('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      submit();
    }
  });
  $('#dialog').modal('show').find('.modal-title').text(title);
}
