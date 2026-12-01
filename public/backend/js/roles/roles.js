"use strict";
$(document).ready(function () {
    function rowFor(element) {
        return $(element).closest('[data-permission-module], tr');
    }
    function sync($row) {
        var $keys = $row.find('.common-key');
        var count = $keys.filter(':checked').length;
        $row.find('.module-toggle').prop('checked', count > 0 && count === $keys.length)
            .prop('indeterminate', count > 0 && count < $keys.length);
        $row.find('.module-count').text('(' + count + '/' + $keys.length + ')');
        $('#permission-count').text($('.permission-picker .common-key:checked').length);
    }
    $(document).on('change', '.module-toggle', function () {
        var $row = rowFor(this);
        $row.find('.common-key').prop('checked', this.checked);
        sync($row);
    });
    $(document).on('change', '.common-key', function () { sync(rowFor(this)); });
    $('.permission-table [data-permission-module], .permission-table tbody tr').each(function () { sync($(this)); });
    $('#permission-search').on('input', function () {
        var query = this.value.trim().toLocaleLowerCase();
        var visible = 0;
        $('[data-permission-module]').each(function () {
            var match = $(this).text().toLocaleLowerCase().includes(query);
            this.hidden = !match;
            if (match) visible++;
        });
        $('#permission-empty').prop('hidden', visible !== 0);
    });
});
