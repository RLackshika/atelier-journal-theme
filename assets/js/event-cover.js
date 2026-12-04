(function ($) {
  'use strict';
  $(function () {
    $('.sgv-event-cover-editor').each(function () {
      const editor = $(this);
      const input = editor.find('.sgv-event-cover-id');
      const preview = editor.find('.sgv-event-cover-preview');
      editor.on('click', '.sgv-event-cover-pick', function (event) {
        event.preventDefault();
        const frame = wp.media({
          title: 'Choose Event Cover Photo',
          library: { type: 'image' },
          button: { text: 'Use as Event Cover' },
          multiple: false
        });
        frame.on('select', function () {
          const item = frame.state().get('selection').first();
          if (!item) return;
          const attachment = item.toJSON();
          input.val(attachment.id);
          const source = (attachment.sizes && attachment.sizes.medium && attachment.sizes.medium.url) || attachment.url;
          preview.empty().append($('<img>', { src: source, alt: 'Selected event cover photograph' }));
          // Also update WordPress's built-in Featured Image value when available.
          $('#_thumbnail_id').val(attachment.id);
        });
        frame.open();
      });
      editor.on('click', '.sgv-event-cover-remove', function (event) {
        event.preventDefault();
        input.val('');
        preview.empty().append($('<p>', { class: 'description', text: 'No cover photo selected.' }));
        $('#_thumbnail_id').val('-1');
      });
    });
  });
})(jQuery);
