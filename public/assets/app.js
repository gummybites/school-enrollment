$(function () {
    'use strict';

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function flash(ok, message) {
        $('#flash').empty().append($('<div>').addClass('alert alert-' + (ok ? 'success' : 'danger')).text(message));
    }

    // Add / remove a section. The server answers with the re-rendered builder,
    // for refusals too, so seat counts are always current.
    $(document).on('click', '.js-section', function () {
        var $button = $(this);
        $('.js-section').prop('disabled', true);

        $.post($button.data('url'), { section_id: $button.data('section') })
            .always(function (first, status) {
                var body = status === 'success' ? first : first.responseJSON;
                if (body && body.html) {
                    $('#builder').html(body.html);
                    flash(body.ok, body.message);
                } else {
                    flash(false, (body && body.message) || 'Something went wrong. Reload the page and try again.');
                }
            });
    });

    // Fee preview for the chosen payment plan.
    var previewRequest = null;
    $(document).on('change', '#plan_id', function () {
        if (previewRequest) {
            previewRequest.abort();
        }
        previewRequest = $.get($(this).data('preview') + '/' + $(this).val())
            .done(function (html) { $('#fees').html(html); });
    });

    // Live student search.
    var timer = null;
    var searchRequest = null;
    $('#student-search').on('input', function () {
        var $input = $(this);
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (searchRequest) {
                searchRequest.abort();
            }
            searchRequest = $.get($input.data('url'), { q: $input.val() })
                .done(function (html) { $('#student-rows').html(html); });
        }, 250);
    });

    $(document).on('submit', 'form[data-confirm]', function () {
        return window.confirm($(this).data('confirm'));
    });

    $('#print').on('click', function () { window.print(); });
});
