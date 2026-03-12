/**
 * Auto Alt Text Generator - Admin JavaScript
 */

(function ($) {
  "use strict";

  // Store scanned images data
  var scannedImages = [];
  var processedCount = 0;

  /**
   * Initialize the plugin
   */
  function init() {
    // Bulk Generator page
    if ($("#aatg-scan-btn").length) {
      initBulkGenerator();
    }

    // Dashboard refresh
    if ($(".aatg-refresh-stats").length) {
      initDashboardRefresh();
    }

    // Post editor warning
    if ($(".aatg-post-warning").length) {
      initPostWarning();
    }
  }

  /**
   * Initialize bulk generator functionality
   */
  function initBulkGenerator() {
    var $scanBtn = $("#aatg-scan-btn");
    var $generateBtn = $("#aatg-generate-btn");
    var $applyBtn = $("#aatg-apply-btn");
    var $refreshBtn = $("#aatg-refresh-btn");
    var $resultsWrapper = $(".aatg-results-wrapper");
    var $progressWrapper = $(".aatg-progress-wrapper");
    var $noResults = $(".aatg-no-results");
    var $errorMessage = $(".aatg-error-message");

    // Scan images
    $scanBtn.on("click", function () {
      scanImages();
    });

    // Generate alt text
    $generateBtn.on("click", function () {
      generateAltText();
    });

    // Apply changes
    $applyBtn.on("click", function () {
      applyChanges();
    });

    // Apply selected
    $(document).on("click", "#aatg-apply-selected-btn", function () {
      applySelectedChanges();
    });

    // Refresh
    $refreshBtn.on("click", function () {
      location.reload();
    });

    // Select all checkbox
    $(document).on("change", "#aatg-select-all", function () {
      var isChecked = $(this).prop("checked");
      $(".aatg-image-checkbox").prop("checked", isChecked);
      updateSelectedCount();
    });

    // Individual checkbox
    $(document).on("change", ".aatg-image-checkbox", function () {
      updateSelectedCount();
    });

    // Edit generated alt text
    $(document).on("change", ".generated-alt-input", function () {
      var $row = $(this).closest("tr");
      $row.addClass("edited");
      $row
        .find(".aatg-status-badge")
        .removeClass("pending generated")
        .addClass("edited-status")
        .text(aatg_vars.strings.edited || "Edited");
    });

    /**
     * Scan images for missing alt text
     */
    function scanImages() {
      showProgress(aatg_vars.strings.scanning, 0);
      $scanBtn.prop("disabled", true);

      $.ajax({
        url: aatg_vars.ajax_url,
        type: "POST",
        data: {
          action: "aatg_scan_images",
          nonce: aatg_vars.nonce,
        },
        success: function (response) {
          if (response.success) {
            scannedImages = response.data.images;
            processedCount = 0;

            if (scannedImages.length > 0) {
              displayResults(scannedImages);
              $generateBtn.prop("disabled", false);
              $noResults.hide();
            } else {
              $resultsWrapper.hide();
              $noResults.show();
              hideProgress();
            }
          } else {
            showError(response.data || "Error scanning images");
          }
          $scanBtn.prop("disabled", false);
          hideProgress();
        },
        error: function () {
          showError("Error communicating with server");
          $scanBtn.prop("disabled", false);
          hideProgress();
        },
      });
    }

    /**
     * Display scan results
     */
    function displayResults(images) {
      var $tbody = $("#aatg-results-body");
      $tbody.empty();

      $.each(images, function (index, image) {
        var html = '<tr data-id="' + image.id + '">';
        html +=
          '<td><input type="checkbox" class="aatg-image-checkbox" value="' +
          image.id +
          '" checked /></td>';
        html +=
          '<td class="column-image"><img src="' +
          image.url +
          '" alt="" /></td>';
        html += "<td>" + image.filename + "</td>";
        html +=
          '<td class="current-alt">' +
          (image.current_alt || "<em>Empty</em>") +
          "</td>";
        html +=
          '<td><input type="text" class="generated-alt-input" value="' +
          image.generated_alt +
          '" data-original="' +
          image.generated_alt +
          '" /></td>';
        html +=
          '<td><span class="aatg-status-badge pending">' +
          (aatg_vars.strings.pending || "Pending") +
          "</span></td>";
        html += "</tr>";
        $tbody.append(html);
      });

      $(".aatg-results-count").text(
        images.length + " " + (aatg_vars.strings.imagesFound || "images found"),
      );
      $resultsWrapper.show();
    }

    /**
     * Generate alt text for images
     */
    function generateAltText() {
      var attachmentIds = scannedImages.map(function (img) {
        return img.id;
      });

      showProgress(aatg_vars.strings.generating, 0);
      $generateBtn.prop("disabled", true);

      // Process in batches
      var batchSize = 50;
      var batches = [];

      for (var i = 0; i < attachmentIds.length; i += batchSize) {
        batches.push(attachmentIds.slice(i, i + batchSize));
      }

      var currentBatch = 0;
      var results = {};

      function processBatch() {
        if (currentBatch >= batches.length) {
          // All batches processed
          updateGeneratedAlt(results);
          $generateBtn.prop("disabled", false);
          $applyBtn.prop("disabled", false);
          hideProgress();
          return;
        }

        var batch = batches[currentBatch];
        var progress = Math.round((currentBatch / batches.length) * 100);
        showProgress(
          aatg_vars.strings.generating +
            " " +
            (currentBatch + 1) +
            "/" +
            batches.length,
          progress,
        );

        $.ajax({
          url: aatg_vars.ajax_url,
          type: "POST",
          data: {
            action: "aatg_generate_alt",
            nonce: aatg_vars.nonce,
            attachment_ids: batch,
          },
          success: function (response) {
            if (response.success) {
              $.extend(results, response.data);
            }
            currentBatch++;
            processBatch();
          },
          error: function () {
            currentBatch++;
            processBatch();
          },
        });
      }

      processBatch();
    }

    /**
     * Update generated alt text in table
     */
    function updateGeneratedAlt(results) {
      $.each(results, function (id, alt) {
        var $row = $('tr[data-id="' + id + '"]');
        if ($row.length) {
          $row.find(".generated-alt-input").val(alt);
          $row
            .find(".aatg-status-badge")
            .removeClass("pending")
            .addClass("generated")
            .text(aatg_vars.strings.generated || "Generated");
        }
      });
    }

    /**
     * Apply all changes
     */
    function applyChanges() {
      if (!confirm(aatg_vars.strings.confirm_apply)) {
        return;
      }

      var updates = [];

      $("#aatg-results-body tr").each(function () {
        var $row = $(this);
        var id = $row.data("id");
        var alt = $row.find(".generated-alt-input").val();

        if (alt) {
          updates.push({ id: id, alt: alt });
        }
      });

      if (updates.length === 0) {
        showError("No changes to apply");
        return;
      }

      applyUpdates(updates);
    }

    /**
     * Apply selected changes
     */
    function applySelectedChanges() {
      var updates = [];

      $(".aatg-image-checkbox:checked").each(function () {
        var id = $(this).val();
        var $row = $('tr[data-id="' + id + '"]');
        var alt = $row.find(".generated-alt-input").val();

        if (alt) {
          updates.push({ id: id, alt: alt });
        }
      });

      if (updates.length === 0) {
        showError("Please select images to update");
        return;
      }

      applyUpdates(updates);
    }

    /**
     * Apply updates via AJAX
     */
    function applyUpdates(updates) {
      showProgress(aatg_vars.strings.applying, 0);
      $("#aatg-apply-btn").prop("disabled", true);
      $("#aatg-apply-selected-btn").prop("disabled", true);

      // Process in batches
      var batchSize = 50;
      var batches = [];

      for (var i = 0; i < updates.length; i += batchSize) {
        batches.push(updates.slice(i, i + batchSize));
      }

      var currentBatch = 0;
      var successCount = 0;

      function processBatch() {
        if (currentBatch >= batches.length) {
          showProgress("Complete!", 100);
          showToast(
            aatg_vars.strings.success + " " + successCount + " images updated",
            "success",
          );
          hideProgress();

          // Update status badges
          $(".aatg-status-badge")
            .removeClass("pending generated edited-status")
            .addClass("applied")
            .text(aatg_vars.strings.applied || "Applied");

          setTimeout(function () {
            location.reload();
          }, 2000);

          return;
        }

        var batch = batches[currentBatch];
        var progress = Math.round((currentBatch / batches.length) * 100);
        showProgress(
          aatg_vars.strings.applying +
            " " +
            (currentBatch + 1) +
            "/" +
            batches.length,
          progress,
        );

        $.ajax({
          url: aatg_vars.ajax_url,
          type: "POST",
          data: {
            action: "aatg_apply_alt",
            nonce: aatg_vars.nonce,
            updates: batch,
          },
          success: function (response) {
            if (response.success) {
              successCount += response.data.count;
            }
            currentBatch++;
            processBatch();
          },
          error: function () {
            currentBatch++;
            processBatch();
          },
        });
      }

      processBatch();
    }

    /**
     * Update selected count
     */
    function updateSelectedCount() {
      var count = $(".aatg-image-checkbox:checked").length;
      $("#aatg-apply-selected-btn").prop("disabled", count === 0);
    }

    /**
     * Show progress bar
     */
    function showProgress(status, percent) {
      $(".aatg-progress-wrapper").show();
      $(".aatg-progress-fill").css("width", percent + "%");
      $(".aatg-progress-text").text(percent + "%");
      $(".aatg-progress-status").text(status);
    }

    /**
     * Hide progress bar
     */
    function hideProgress() {
      setTimeout(function () {
        $(".aatg-progress-wrapper").hide();
      }, 1000);
    }

    /**
     * Show error message
     */
    function showError(message) {
      $(".aatg-error-message").show().find("p").text(message);
      hideProgress();
    }
  }

  /**
   * Initialize dashboard refresh
   */
  function initDashboardRefresh() {
    $(".aatg-refresh-stats").on("click", function () {
      location.reload();
    });
  }

  /**
   * Initialize post warning actions
   */
  function initPostWarning() {
    $(".aatg-post-warning").each(function () {
      var $warning = $(this);
      var postId = $warning.data("post-id");
      var missing = $warning.data("missing");

      // Generate Now button
      $warning.find(".aatg-generate-now").on("click", function (e) {
        e.preventDefault();
        generateForPost(postId, missing);
      });

      // Ignore button
      $warning.find(".aatg-ignore-warning").on("click", function (e) {
        e.preventDefault();
        $warning.slideUp();
      });
    });
  }

  /**
   * Generate alt text for post images
   */
  function generateForPost(postId, missing) {
    $.ajax({
      url: aatg_vars.ajax_url,
      type: "POST",
      data: {
        action: "aatg_check_post_images",
        nonce: aatg_vars.nonce,
        post_id: postId,
      },
      success: function (response) {
        if (response.success) {
          var images = response.data.images;
          var updates = [];

          images.forEach(function (img) {
            if (!img.has_alt && img.attachment_id) {
              // Get generated alt from server
              updates.push(img.attachment_id);
            }
          });

          if (updates.length > 0) {
            $.ajax({
              url: aatg_vars.ajax_url,
              type: "POST",
              data: {
                action: "aatg_generate_alt",
                nonce: aatg_vars.nonce,
                attachment_ids: updates,
              },
              success: function (genResponse) {
                if (genResponse.success) {
                  var altUpdates = [];

                  Object.keys(genResponse.data).forEach(function (id) {
                    altUpdates.push({
                      id: id,
                      alt: genResponse.data[id],
                    });
                  });

                  $.ajax({
                    url: aatg_vars.ajax_url,
                    type: "POST",
                    data: {
                      action: "aatg_apply_alt",
                      nonce: aatg_vars.nonce,
                      updates: altUpdates,
                    },
                    success: function () {
                      showToast(aatg_vars.strings.success, "success");
                      $(".aatg-post-warning").slideUp();
                    },
                  });
                }
              },
            });
          }
        }
      },
    });
  }

  /**
   * Show toast notification
   */
  function showToast(message, type) {
    var $toast = $(
      '<div class="aatg-toast ' + type + '">' + message + "</div>",
    );
    $("body").append($toast);

    setTimeout(function () {
      $toast.fadeOut(function () {
        $(this).remove();
      });
    }, 3000);
  }

  // Initialize on document ready
  $(document).ready(init);
})(jQuery);
