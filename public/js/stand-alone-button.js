(function( $ ){

  // Centered, and large enough to show the folders and every action.
  function windowFeatures() {
    var width = Math.min(1200, Math.round(window.screen.availWidth * 0.9));
    var height = Math.min(800, Math.round(window.screen.availHeight * 0.85));
    var left = (window.screen.availLeft || 0) + Math.round((window.screen.availWidth - width) / 2);
    var top = (window.screen.availTop || 0) + Math.round((window.screen.availHeight - height) / 2);
    return 'width=' + width + ',height=' + height + ',left=' + left + ',top=' + top;
  }

  $.fn.filemanager = function(type, options) {
    type = type || 'file';

    this.on('click', function(e) {
      var route_prefix = (options && options.prefix) ? options.prefix : '/filemanager';
      var target_input = $('#' + $(this).data('input'));
      var target_preview = $('#' + $(this).data('preview'));
      window.open(route_prefix + '?type=' + type, 'FileManager', (options && options.features) || windowFeatures());
      window.SetUrl = function (items) {
        var file_path = items.map(function (item) {
          return item.url;
        }).join(',');

        // set the value of the desired input to image url
        target_input.val('').val(file_path).trigger('change');

        // clear previous preview
        target_preview.html('');

        // set or change the preview image src
        items.forEach(function (item) {
          if (!item.thumb_url) {
            return; // files without a thumbnail get no preview
          }
          target_preview.append(
            $('<img>').css('height', '5rem').attr('src', item.thumb_url)
          );
        });

        // trigger change event
        target_preview.trigger('change');
      };
      return false;
    });
  }

})(jQuery);
