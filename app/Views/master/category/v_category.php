<?= $this->include('template/v_header') ?>
<?= $this->include('template/v_appbar') ?>
<div class="main-content content margin-t-4">
    <div class="card p-x shadow-sm w-100">
        <div class="card-header dflex align-center justify-between">
            <div class="dflex align-center" style="gap: 10px;">
                <button class="btn btn-primary dflex align-center" type="button" onclick="exportCategory()">
                    <i class="bx bx-export margin-r-2"></i>
                    <span class="fw-normal fs-7">Export to Excel</span>
                </button>
                <button class="btn btn-primary dflex align-center"
                    onclick="window.location.href='<?= getURL('category/exportPdf') ?>'">
                    <i class="bx bx-export margin-r-2"></i>
                    <span class="fw-normal fs-7">Export to PDF</span>
                </button>
                <button class="btn btn-primary dflex align-center margin-l-2"
                    onclick="return modalForm('Import Category', 'modal-lg', '<?= getURL('category/formImport') ?>')">
                    <i class="bx bx-download margin-r-2"></i>
                    <span class="fw-normal fs-7">Import</span>
                </button>
            </div>
            <button class="btn btn-primary dflex align-center"
                onclick="return modalForm('Add Category', 'modal-lg', '<?= getURL('category/form') ?>')">
                <i class="bx bx-plus-circle margin-r-2"></i>
                <span class="fw-normal fs-7">Add New</span>
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive margin-t-14p">
                <div class="form-group mb-3">
                    <label for="filter-user">Filter by Creator</label>
                    <div class="filter-flex">
                        <select id="filter-user" class="form-control">
                            <option value="">All Users</option>
                        </select>

                        <button type="button" class="btn btn-primary dflex align-center" onclick="refresh()">
                            <span class="fw-normal fs-7">Filter</span>
                        </button>
                    </div>
                </div>

                <table id="table-category" class="table table-bordered table-master fs-7 w-100">
                    <thead>
                        <tr>
                            <td class="tableheader">No</td>
                            <td class="tableheader">CategoryName</td>
                            <td class="tableheader">Description</td>
                            <td class="tableheader">FilePath</td>
                            <td class="tableheader">Created By</td>
                            <td class="tableheader">Created Date</td>
                            <td class="tableheader">Updated By</td>
                            <td class="tableheader">Updated Date</td>
                            <td class="tableheader">Actions</td>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->include('template/v_footer') ?>
<script>
    let appliedCreatedBy = '';
    let isLoadingUsers = false;
    let allowSelect2Open = false;

    if ($.fn.DataTable.isDataTable('#table-category')) {
        $('#table-category').DataTable().destroy();
    }

    tbl = $('#table-category').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '<?= base_url('category/datatableByCreator') ?>',
            type: 'POST',
            data: function (d) {
                d.createdby = appliedCreatedBy;
            }
        }
    });

    $('#filter-user').select2({
        placeholder: 'Select a creator',
        allowClear: true,
        minimumResultsForSearch: 0,
    });

    $('#filter-user').on('select2:opening', function (e) {
        if (allowSelect2Open) {
            allowSelect2Open = false;
            return;
        }
        e.preventDefault();
        if (isLoadingUsers) return;
        isLoadingUsers = true;

        loadUserOptions().always(function () {
            isLoadingUsers = false;

            allowSelect2Open = true;
            $('#filter-user').select2('open');
        });
    });

    function loadUserOptions() {
        return $.ajax({
            url: '<?= base_url('category/getUserOptions') ?>',
            type: 'POST',
            dataType: 'json',

            success: function (res) {
                const select = $('#filter-user');
                const selectedValue = select.val();

                select.empty();

                if (res.results && res.results.length > 0) {
                    $.each(res.results, function (index, user) {
                        select.append(
                            new Option(
                                user.username,
                                user.userid,
                                false,
                                false
                            )
                        );
                    });
                }

                if (select.find('option[value="' + selectedValue + '"]').length) {
                    select.val(selectedValue);
                } else {
                    select.val('');
                }

                select.trigger('change.select2');
            },

            error: function (xhr, status, error) {
                console.log('AJAX status:', status);
                console.log('AJAX error:', error);
                console.log('Server response:', xhr.responseText);
            }
        });
    }

    function refresh() {
        appliedCreatedBy = $('#filter-user').val();
        tbl.ajax.reload();
    }

    function exportCategory() {
        const createdby = appliedCreatedBy;

        const form = $('<form>', {
            action: '<?= base_url('category/export') ?>',
            method: 'POST'
        });

        form.append($('<input>', {
            type: 'hidden',
            name: 'createdby',
            value: appliedCreatedBy
        }));

        $('body').append(form);
        form.submit();
        form.remove();
    }
</script>
</body>

</html>