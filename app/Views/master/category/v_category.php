<?= $this->include('template/v_header') ?>
<?= $this->include('template/v_appbar') ?>
<div class="main-content content margin-t-4">
    <div class="card p-x shadow-sm w-100">
        <div class="card-header dflex align-center justify-between">
            <div class="dflex align-center" style="gap: 10px;">
                <button class="btn btn-primary dflex align-center"
                    onclick="window.location.href='<?= getURL('category/export') ?>'">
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

        <div class="form-group mb-3">
            <label for="filter-user">Filter by Creator</label>
            <select id="filter-user" class="form-control" style="width: 250px;">
                <option value="">All Users</option>
            </select>
        </div>
    </div>
</div>
<?= $this->include('template/v_footer') ?>
<script>
    if ($.fn.DataTable.isDataTable('#table-category')) {
        $('#table-category').DataTable().destroy();
    }

    tbl = $('#table-category').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '<?= getURL('category/datatableByCreator') ?>',
            type: 'POST',
            data: function (d) {
                d.createdby = $('#filter-user').val();
            }
        }
    });

    $.ajax({
        url: '<?= getURL('category/getUserOptions') ?>',
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            console.log('User options response:', res);

            $('#filter-user').empty();
            $('#filter-user').append(
                $('<option>', {
                    value: '',
                    text: 'All Users'
                })
            );

            if (res.results && res.results.length > 0) {
                $.each(res.results, function (index, user) {
                    $('#filter-user').append(
                        $('<option>', {
                            value: user.userid,
                            text: user.username
                        })
                    );
                });
            }
        },
        error: function (xhr, status, error) {
            console.log('AJAX status:', status);
            console.log('AJAX error:', error);
            console.log('Server response:', xhr.responseText);
        }
    });

    $('#filter-user').on('change', function () {
        tbl.ajax.reload();
    });

</script>
</body>

</html>