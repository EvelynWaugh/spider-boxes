(function ($) {
  function refreshRange($input) {
    $input.closest(".spider-boxes-range-container").find(".spider-boxes-range-current").text($input.val());
  }

  $(document).on("input", ".spider-boxes-range-field", function () {
    refreshRange($(this));
  });

  $(document).on("click", ".spider-boxes-pane-toggle", function () {
    var $pane = $(this).closest(".spider-boxes-pane");
    var collapsed = $pane.toggleClass("is-collapsed").hasClass("is-collapsed");
    $(this).attr("aria-expanded", collapsed ? "false" : "true");
    $pane.find(".spider-boxes-pane-content").prop("hidden", collapsed);
  });

  $(document).on("click", ".spider-boxes-tab-button", function () {
    var $tabs = $(this).closest(".spider-boxes-tabs");
    var id = $(this).data("tab");
    $tabs.find(".spider-boxes-tab-button").removeClass("is-active");
    $(this).addClass("is-active");
    $tabs.find(".spider-boxes-tab-panel").removeClass("is-active").prop("hidden", true);
    $tabs.find('.spider-boxes-tab-panel[data-component-id="' + id + '"]').addClass("is-active").prop("hidden", false);
  });

  $(document).on("click", ".spider-boxes-media-upload", function (e) {
    e.preventDefault();
    var $field = $(this).closest(".spider-boxes-media-field");
    var multiple = $field.data("multiple") === true || $field.data("multiple") === "true";
    var frame = wp.media({ title: "Choose Media", multiple: multiple, button: { text: "Use this media" } });
    frame.on("select", function () {
      var ids = [];
      var preview = $field.find(".spider-boxes-media-preview").empty();
      frame.state().get("selection").each(function (attachment) {
        var data = attachment.toJSON();
        ids.push(data.id);
        var html = '<div class="spider-boxes-media-item" data-id="' + data.id + '">';
        html += data.type === "image" ? '<img src="' + ((data.sizes && data.sizes.thumbnail && data.sizes.thumbnail.url) || data.url) + '" alt="" />' : data.title;
        html += "</div>";
        preview.append(html);
      });
      $field.find(".spider-boxes-media-value").val(ids.join(","));
    });
    frame.open();
  });

  $(document).on("click", ".spider-boxes-media-clear", function (e) {
    e.preventDefault();
    var $field = $(this).closest(".spider-boxes-media-field");
    $field.find(".spider-boxes-media-preview").empty();
    $field.find(".spider-boxes-media-value").val("");
  });

  $(document).on("click", ".spider-boxes-repeater-add", function (e) {
    e.preventDefault();
    var $repeater = $(this).closest(".spider-boxes-repeater");
    var $items = $repeater.find(".spider-boxes-repeater-items");
    var max = parseInt($repeater.data("max"), 10) || 0;
    if (max > 0 && $items.children().length >= max) {
      return;
    }
    var index = $items.children().length;
    var html = $repeater.find(".spider-boxes-repeater-template").html().replace(/\[9999\]/g, "[" + index + "]").replace(/_9999_/g, "_" + index + "_");
    $items.append(html);
  });

  $(document).on("click", ".spider-boxes-repeater-remove", function (e) {
    e.preventDefault();
    var $repeater = $(this).closest(".spider-boxes-repeater");
    var min = parseInt($repeater.data("min"), 10) || 0;
    var $items = $repeater.find(".spider-boxes-repeater-items");
    if ($items.children().length <= min) {
      return;
    }
    $(this).closest(".spider-boxes-repeater-item").remove();
  });
})(jQuery);
